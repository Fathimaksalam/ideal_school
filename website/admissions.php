<?php
/**
 * Public Website — Admission Form
 * Fields aligned with littleflowerschool.ac.in/academic/admission style.
 */

$school = require __DIR__ . '/../config/school.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../lib/admission_ack.php';
require_once __DIR__ . '/../lib/contact_info.php';
$school = school_apply_contact($school, $pdo ?? null);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$admissions = $school['admissions'];
$uploadDir  = dirname(__DIR__) . '/media/admissions/';

$success = '';
$error   = '';
$ackDownloadUrl = '';
$applicationNo  = '';
$old = [
    'student_name'        => '',
    'date_of_birth'       => '',
    'gender'              => '',
    'student_class'       => '',
    'religion'            => '',
    'caste'               => '',
    'father_name'         => '',
    'father_occupation'   => '',
    'mother_name'         => '',
    'mother_occupation'   => '',
    'contact_no'          => '',
    'whatsapp'            => '',
    'mobile'              => '',
    'aadhar_no'           => '',
    'email'               => '',
    'place_of_birth'      => '',
    'identification_mark' => '',
    'address'             => '',
];

if (empty($_SESSION['form_csrf'])) {
    $_SESSION['form_csrf'] = bin2hex(random_bytes(32));
}

function save_admission_photo(array $file, string $uploadDir, string &$error): ?string
{
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please upload a valid student photo (JPG, PNG, or WebP).';
        return null;
    }

    $finfo   = new finfo(FILEINFO_MIME_TYPE);
    $mime    = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        $error = 'Student photo must be JPG, PNG, or WebP.';
        return null;
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        $error = 'Student photo must be 2 MB or smaller.';
        return null;
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'admission_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destPath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $error = 'Could not save the student photo. Please try again.';
        return null;
    }

    return '/media/admissions/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');

    foreach (array_keys($old) as $key) {
        $old[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (!hash_equals($_SESSION['form_csrf'], $token)) {
        $error = 'Invalid form session. Please refresh the page and try again.';
    } elseif (!$pdo) {
        $error = 'Unable to connect to the database. Please try again later or call the school office.';
    } else {
        $required = [
            'student_name' => 'Student Name',
            'date_of_birth' => 'Date of Birth',
            'gender' => 'Gender',
            'student_class' => 'Class',
            'religion' => 'Religion',
            'caste' => 'Caste',
            'father_name' => "Father's Name",
            'father_occupation' => "Father's Occupation",
            'mother_name' => "Mother's Name",
            'mother_occupation' => "Mother's Occupation",
            'contact_no' => 'Contact No.',
            'whatsapp' => 'WhatsApp',
            'mobile' => 'Mobile',
            'place_of_birth' => 'Place of Birth',
            'identification_mark' => 'Identification Mark',
            'address' => 'Address',
        ];

        foreach ($required as $key => $label) {
            if ($old[$key] === '') {
                $error = $label . ' is required.';
                break;
            }
        }

        if ($error === '' && !in_array($old['gender'], ['Male', 'Female'], true)) {
            $error = 'Please select a valid Gender.';
        }

        if ($error === '' && !in_array($old['student_class'], $admissions['class_options'], true)) {
            $error = 'Please select a valid Class.';
        }

        if ($error === '' && !in_array($old['religion'], $admissions['religion_options'], true)) {
            $error = 'Please select a valid Religion.';
        }

        if ($error === '' && !in_array($old['caste'], $admissions['caste_options'], true)) {
            $error = 'Please select a valid Caste.';
        }

        if ($error === '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $old['date_of_birth'])) {
            $error = 'Please enter a valid Date of Birth.';
        }

        if ($error === '' && $old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid Email address.';
        }

        if ($error === '' && $old['aadhar_no'] !== '' && !preg_match('/^\d{12}$/', preg_replace('/\s+/', '', $old['aadhar_no']))) {
            $error = 'Aadhaar No. must be 12 digits if provided.';
        }

        $photoPath = null;
        if ($error === '') {
            $photoPath = save_admission_photo($_FILES['student_photo'] ?? [], $uploadDir, $error);
        }

        if ($error === '') {
            try {
                $ackToken = bin2hex(random_bytes(16));
                $stmt = $pdo->prepare("
                    INSERT INTO admission_enquiries (
                        student_name, date_of_birth, gender, student_class, photo_path,
                        religion, caste, father_name, father_occupation, mother_name, mother_occupation,
                        contact_no, whatsapp, mobile, aadhar_no, email, place_of_birth, identification_mark, address, status, ack_token
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', ?)
                ");
                $stmt->execute([
                    $old['student_name'],
                    $old['date_of_birth'],
                    $old['gender'],
                    $old['student_class'],
                    $photoPath,
                    $old['religion'],
                    $old['caste'],
                    $old['father_name'],
                    $old['father_occupation'],
                    $old['mother_name'],
                    $old['mother_occupation'],
                    $old['contact_no'],
                    $old['whatsapp'],
                    $old['mobile'],
                    $old['aadhar_no'] !== '' ? preg_replace('/\s+/', '', $old['aadhar_no']) : null,
                    $old['email'] !== '' ? $old['email'] : null,
                    $old['place_of_birth'],
                    $old['identification_mark'],
                    $old['address'],
                    $ackToken,
                ]);

                $enquiryNo = (int) $pdo->lastInsertId();
                $applicationNo = admission_application_no($enquiryNo);
                $ackDownloadUrl = admission_ack_download_url($enquiryNo, $ackToken);
                $success = 'Application Form Submitted Successfully. Your Application No: ' . $applicationNo;

                $_SESSION['admission_ack'] = [
                    'application_no' => $applicationNo,
                    'download_url'   => $ackDownloadUrl,
                ];

                foreach (array_keys($old) as $key) {
                    $old[$key] = '';
                }
                $_SESSION['form_csrf'] = bin2hex(random_bytes(32));
            } catch (Throwable $e) {
                if ($photoPath) {
                    $full = dirname(__DIR__) . $photoPath;
                    if (is_file($full)) {
                        @unlink($full);
                    }
                }
                $error = 'Something went wrong while saving your application. Please try again or contact the school office.';
            }
        }
    }
}

// After a successful submit in this browser session, keep the PDF download available
if ($success === '' && $error === '' && !empty($_SESSION['admission_ack']['download_url']) && !empty($_SESSION['admission_ack']['application_no'])) {
    $ackDownloadUrl = (string) $_SESSION['admission_ack']['download_url'];
    $applicationNo  = (string) $_SESSION['admission_ack']['application_no'];
}

$pageTitle = 'Admission';
require_once __DIR__ . '/../lib/page_banners.php';
$pageBanner = page_banner_path($pdo ?? null, 'admissions');
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner<?= $pageBanner !== '' ? ' has-photo' : '' ?>">
    <?= page_banner_photo_html($pageBanner) ?>
    <div class="container">
        <span class="hero-eyebrow">Academic</span>
        <h1><?= htmlspecialchars($admissions['heading'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p><?= htmlspecialchars($admissions['tagline'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width: 980px;">
        <div class="reveal admission-intro" style="margin-bottom: 2rem;">
            <span class="section-kicker">New Admission</span>
            <h2>Admission Form</h2>
            <div class="title-accent"></div>
            <p class="admission-copy"><?= htmlspecialchars($admissions['intro'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php if (!empty($admissions['support'])): ?>
                <div class="admission-support">
                    <h3><?= htmlspecialchars($admissions['support_heading'] ?? 'Educational Support and Fee Concessions', ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($admissions['support'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php endif; ?>
        </div>

        <div class="admission-form-panel reveal" id="admission-form">
            <?php if ($success !== ''): ?>
                <div class="admission-ack-box">
                    <div class="form-alert form-alert-success" style="margin-bottom: 0;"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
                    <?php if ($ackDownloadUrl !== ''): ?>
                        <p class="admission-ack-note">Download your acknowledgement PDF with the application number and student details. Please keep a copy for your records and bring it when you meet the Principal.</p>
                        <a class="btn btn-primary" href="<?= htmlspecialchars($ackDownloadUrl, ENT_QUOTES, 'UTF-8') ?>">Download Acknowledgement PDF</a>
                    <?php endif; ?>
                </div>
            <?php elseif ($ackDownloadUrl !== '' && $error === ''): ?>
                <div class="admission-ack-box">
                    <p class="admission-ack-note" style="margin: 0;">Your last application (<strong><?= htmlspecialchars($applicationNo, ENT_QUOTES, 'UTF-8') ?></strong>) acknowledgement is still available to download.</p>
                    <a class="btn btn-primary" href="<?= htmlspecialchars($ackDownloadUrl, ENT_QUOTES, 'UTF-8') ?>">Download Acknowledgement PDF</a>
                </div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="form-alert form-alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="post" action="/website/admissions#admission-form" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['form_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                <h3 class="admission-form-section">Student Details</h3>
                <div class="admission-form-grid">
                    <div class="field">
                        <label for="student_name">Name *</label>
                        <input type="text" id="student_name" name="student_name" placeholder="Name" value="<?= htmlspecialchars($old['student_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="date_of_birth">Date of Birth *</label>
                        <input type="date" id="date_of_birth" name="date_of_birth" value="<?= htmlspecialchars($old['date_of_birth'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="gender">Gender *</label>
                        <select id="gender" name="gender" required>
                            <option value="">--Select--</option>
                            <option value="Male" <?= $old['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                            <option value="Female" <?= $old['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="student_class">Class *</label>
                        <select id="student_class" name="student_class" required>
                            <option value="">--Select--</option>
                            <?php foreach ($admissions['class_options'] as $cls): ?>
                                <option value="<?= htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') ?>" <?= $old['student_class'] === $cls ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="student_photo">Student Photo *</label>
                        <input type="file" id="student_photo" name="student_photo" accept="image/jpeg,image/png,image/webp" required>
                        <p class="upload-size-hint">JPG, PNG or WebP. File size up to 2 MB. Passport-size photo, about 600 × 800 px.</p>
                    </div>
                    <div class="field">
                        <label for="religion">Religion *</label>
                        <select id="religion" name="religion" required>
                            <option value="">--Select--</option>
                            <?php foreach ($admissions['religion_options'] as $rel): ?>
                                <option value="<?= htmlspecialchars($rel, ENT_QUOTES, 'UTF-8') ?>" <?= $old['religion'] === $rel ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($rel, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="caste">Caste *</label>
                        <select id="caste" name="caste" required>
                            <option value="">--Select--</option>
                            <?php foreach ($admissions['caste_options'] as $caste): ?>
                                <option value="<?= htmlspecialchars($caste, ENT_QUOTES, 'UTF-8') ?>" <?= $old['caste'] === $caste ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($caste, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="place_of_birth">Place of Birth *</label>
                        <input type="text" id="place_of_birth" name="place_of_birth" placeholder="Place of Birth" value="<?= htmlspecialchars($old['place_of_birth'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="identification_mark">Identification Mark *</label>
                        <input type="text" id="identification_mark" name="identification_mark" placeholder="Identification Mark" value="<?= htmlspecialchars($old['identification_mark'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="aadhar_no">Aadhar No.</label>
                        <input type="text" id="aadhar_no" name="aadhar_no" placeholder="Aadhar No." value="<?= htmlspecialchars($old['aadhar_no'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <h3 class="admission-form-section">Parent Details</h3>
                <div class="admission-form-grid">
                    <div class="field">
                        <label for="father_name">Father's Name *</label>
                        <input type="text" id="father_name" name="father_name" placeholder="Father's Name" value="<?= htmlspecialchars($old['father_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="father_occupation">Father's Occupation *</label>
                        <input type="text" id="father_occupation" name="father_occupation" placeholder="Father's Occupation" value="<?= htmlspecialchars($old['father_occupation'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="mother_name">Mother's Name *</label>
                        <input type="text" id="mother_name" name="mother_name" placeholder="Mother's Name" value="<?= htmlspecialchars($old['mother_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="mother_occupation">Mother's Occupation *</label>
                        <input type="text" id="mother_occupation" name="mother_occupation" placeholder="Mother's Occupation" value="<?= htmlspecialchars($old['mother_occupation'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                </div>

                <h3 class="admission-form-section">Contact Details</h3>
                <div class="admission-form-grid">
                    <div class="field">
                        <label for="contact_no">Contact No. *</label>
                        <input type="tel" id="contact_no" name="contact_no" placeholder="Contact No." value="<?= htmlspecialchars($old['contact_no'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="whatsapp">Whatsapp *</label>
                        <input type="tel" id="whatsapp" name="whatsapp" placeholder="Whatsapp" value="<?= htmlspecialchars($old['whatsapp'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="mobile">Mobile *</label>
                        <input type="tel" id="mobile" name="mobile" placeholder="Mobile" value="<?= htmlspecialchars($old['mobile'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="Email" value="<?= htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="field full">
                        <label for="address">Address *</label>
                        <textarea id="address" name="address" rows="3" placeholder="Address" required><?= htmlspecialchars($old['address'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                </div>

                <div class="admission-submit-wrap">
                    <button type="submit" class="btn btn-primary">Submit Application</button>
                </div>
            </form>
        </div>

        <div class="admission-help reveal" style="margin-top: 2.5rem;">
            <div class="admission-meta">
                <div>
                    <strong>Classes Offered</strong>
                    <span><?= htmlspecialchars($admissions['classes'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div>
                    <strong>Office Contact</strong>
                    <span class="admission-phone-list">
                        <?php foreach (($school['contact']['office_phones'] ?? $school['contact']['phones'] ?? []) as $phone): ?>
                            <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', (string) $phone), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string) $phone, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    </span>
                </div>
                <?php if (!empty($school['contact']['principal_phones'])): ?>
                <div>
                    <strong>Principal Contact</strong>
                    <span class="admission-phone-list">
                        <?php foreach ($school['contact']['principal_phones'] as $phone): ?>
                            <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', (string) $phone), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string) $phone, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
            <p class="admission-note"><?= htmlspecialchars($admissions['office_note'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
