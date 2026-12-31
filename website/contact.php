<?php
/**
 * Public Website — Contact page
 */

$school = require __DIR__ . '/../config/school.php';
require __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$success = '';
$error = '';
$old = [
    'name'    => '',
    'email'   => '',
    'phone'   => '',
    'subject' => '',
    'message' => '',
];

if (empty($_SESSION['form_csrf'])) {
    $_SESSION['form_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    foreach (array_keys($old) as $key) {
        $old[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    if (!hash_equals($_SESSION['form_csrf'], $token)) {
        $error = 'Invalid form session. Please refresh the page and try again.';
    } elseif (!$pdo) {
        $error = 'Unable to connect to the database. Please call the school office.';
    } elseif ($old['name'] === '') {
        $error = 'Name is required.';
    } elseif ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($old['subject'] === '') {
        $error = 'Subject is required.';
    } elseif ($old['message'] === '') {
        $error = 'Message is required.';
    } elseif (strlen($old['message']) < 10) {
        $error = 'Please write a slightly longer message so we can help you better.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO contact_messages (name, email, phone, subject, message, status)
                VALUES (?, ?, ?, ?, ?, 'new')
            ");
            $stmt->execute([
                $old['name'],
                $old['email'],
                $old['phone'] !== '' ? $old['phone'] : null,
                $old['subject'],
                $old['message'],
            ]);
            $success = 'Thank you. Your message has been sent. The school office will get back to you soon.';
            foreach (array_keys($old) as $key) {
                $old[$key] = '';
            }
            $_SESSION['form_csrf'] = bin2hex(random_bytes(32));
        } catch (Throwable $e) {
            $error = 'Something went wrong while sending your message. Please try again or call the school office.';
        }
    }
}

require_once __DIR__ . '/../lib/contact_info.php';
$school = school_apply_contact($school, $pdo ?? null);
$contact = $school['contact'];
$pageTitle = 'Contact Us';
require_once __DIR__ . '/../lib/page_banners.php';
$pageBanner = page_banner_path($pdo ?? null, 'contact');
require __DIR__ . '/includes/header.php';
?>

<section class="page-banner<?= $pageBanner !== '' ? ' has-photo' : '' ?>">
    <?= page_banner_photo_html($pageBanner) ?>
    <div class="container">
        <span class="hero-eyebrow">Get in Touch</span>
        <h1>Contact Us</h1>
        <p>Reach Ideal English Medium School (IEMS) for admissions, office enquiries, and general information.</p>
    </div>
</section>

<section class="section contact-section">
    <div class="container contact-layout">
        <aside class="contact-info-card reveal-left">
            <span class="section-kicker">School Office</span>
            <h2>Ideal English Medium School</h2>
            <div class="title-accent"></div>

            <div class="contact-info-list">
                <div class="contact-info-item">
                    <span class="contact-info-label">Address</span>
                    <p><?= htmlspecialchars($contact['address'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <?php
                $officePhones = $contact['office_phones'] ?? $contact['phones'] ?? [];
                $principalPhones = $contact['principal_phones'] ?? [];
                ?>
                <?php if (!empty($officePhones)): ?>
                <div class="contact-info-item">
                    <span class="contact-info-label">Office</span>
                    <p class="contact-phone-list">
                        <?php foreach ($officePhones as $phone): ?>
                            <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', (string) $phone), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string) $phone, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    </p>
                </div>
                <?php endif; ?>
                <?php if (!empty($principalPhones)): ?>
                <div class="contact-info-item">
                    <span class="contact-info-label">Principal</span>
                    <p class="contact-phone-list">
                        <?php foreach ($principalPhones as $phone): ?>
                            <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', (string) $phone), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars((string) $phone, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    </p>
                </div>
                <?php endif; ?>
                <div class="contact-info-item">
                    <span class="contact-info-label">Email</span>
                    <p>
                        <a href="mailto:<?= htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </p>
                </div>
                <div class="contact-info-item">
                    <span class="contact-info-label">Office Hours</span>
                    <p>
                        <?= htmlspecialchars((string) ($contact['office_days'] ?? ''), ENT_QUOTES, 'UTF-8') ?><br>
                        <?= htmlspecialchars((string) ($contact['office_hours'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                </div>
            </div>

            <div class="contact-info-note">
                For admissions, you may also submit the
                <a href="/website/admissions">online admission form</a>
                and then meet the Principal with the required documents.
            </div>
        </aside>

        <div class="contact-form-panel reveal">
            <span class="section-kicker">Write to Us</span>
            <h2>Send a Message</h2>
            <div class="title-accent"></div>
            <p class="contact-form-intro">Share your enquiry and the school office will respond as soon as possible.</p>

            <?php if ($success !== ''): ?>
                <div class="form-alert form-alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="form-alert form-alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="post" action="/website/contact#contact-form" id="contact-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['form_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="contact-form-grid">
                    <div class="field">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($old['name'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Your name" required>
                    </div>
                    <div class="field">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') ?>" placeholder="you@example.com" required>
                    </div>
                    <div class="field">
                        <label for="phone">Phone</label>
                        <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($old['phone'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Optional phone number">
                    </div>
                    <div class="field">
                        <label for="subject">Subject *</label>
                        <input type="text" id="subject" name="subject" value="<?= htmlspecialchars($old['subject'], ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Admission enquiry" required>
                    </div>
                    <div class="field full">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" rows="6" placeholder="Write your message here..." required><?= htmlspecialchars($old['message'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                </div>

                <div class="actions" style="margin-top: 1.25rem;">
                    <button type="submit" class="btn btn-primary">Send Message</button>
                </div>
            </form>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
