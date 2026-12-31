<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require_once __DIR__ . '/../lib/contact_info.php';

$success = '';
$error   = '';
$info    = contact_info_load($pdo);
$officePhones = contact_info_phones($info['phone']);
$principalPhones = contact_info_phones($info['principal_phone'] ?? '');
if ($officePhones === []) {
    $officePhones = [''];
}
if ($principalPhones === []) {
    $principalPhones = [''];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid session token. Please refresh and try again.';
    } elseif (!$pdo) {
        $error = 'Database connection is unavailable.';
    } else {
        $postedOffice = $_POST['office_phones'] ?? [];
        $postedPrincipal = $_POST['principal_phones'] ?? [];
        if (!is_array($postedOffice)) {
            $postedOffice = [];
        }
        if (!is_array($postedPrincipal)) {
            $postedPrincipal = [];
        }

        $officePhones = [];
        foreach ($postedOffice as $postedPhone) {
            $officePhones[] = contact_info_clean_phone((string) $postedPhone);
        }
        $principalPhones = [];
        foreach ($postedPrincipal as $postedPhone) {
            $principalPhones[] = contact_info_clean_phone((string) $postedPhone);
        }
        if ($officePhones === []) {
            $officePhones = [''];
        }
        if ($principalPhones === []) {
            $principalPhones = [''];
        }

        $info = [
            'address'         => trim((string) ($_POST['address'] ?? '')),
            'phone'           => contact_info_join_phones($officePhones),
            'principal_phone' => contact_info_join_phones($principalPhones),
            'email'           => trim((string) ($_POST['email'] ?? '')),
            'office_days'     => trim((string) ($_POST['office_days'] ?? '')),
            'office_hours'    => trim((string) ($_POST['office_hours'] ?? '')),
        ];
        $savedOffice = contact_info_phones($info['phone']);
        $savedPrincipal = contact_info_phones($info['principal_phone']);

        if ($info['address'] === '') {
            $error = 'Address is required.';
        } elseif ($savedOffice === []) {
            $error = 'Please enter at least one office phone number.';
        } elseif (count($savedOffice) > 8) {
            $error = 'You can add up to 8 office phone numbers.';
        } elseif (count($savedPrincipal) > 8) {
            $error = 'You can add up to 8 principal phone numbers.';
        } elseif ($info['email'] === '' || !filter_var($info['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif ($info['office_days'] === '') {
            $error = 'Office days are required.';
        } elseif ($info['office_hours'] === '') {
            $error = 'Office hours are required.';
        } else {
            try {
                contact_info_save($pdo, $info);
                $success = 'Contact information updated. The website now shows these details.';
                $officePhones = $savedOffice;
                $principalPhones = $savedPrincipal !== [] ? $savedPrincipal : [''];
            } catch (Throwable $e) {
                $error = 'Contact information could not be saved. Please try again.';
            }
        }

        if ($error !== '') {
            $officePhones = array_values(array_filter($officePhones, static fn(string $phone): bool => $phone !== ''));
            $principalPhones = array_values(array_filter($principalPhones, static fn(string $phone): bool => $phone !== ''));
            if ($officePhones === []) {
                $officePhones = [''];
            }
            if ($principalPhones === []) {
                $principalPhones = [''];
            }
        }
    }
}

$adminPage  = 'contact_info';
$adminTitle = 'Contact Info';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Contact Info</h1>
        <p class="page-lead">Update the school office address, office and principal phone numbers, email, and timings. These appear on the Contact page, footer, and admissions page.</p>
    </div>
    <a href="/website/contact" target="_blank" class="btn btn-outline">Open Contact Page &rarr;</a>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="card">
    <h2>School office</h2>
    <form method="post" action="/admin/contact_info" id="contact-info-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="field">
            <label for="address">Address</label>
            <textarea id="address" name="address" rows="3" required><?= htmlspecialchars($info['address'], ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="field phone-admin-field">
            <label>Office contact numbers</label>
            <p class="field-hint">Add every office number that parents should see on the website.</p>
            <div class="phone-admin-list" id="office-phone-fields">
                <?php foreach ($officePhones as $index => $phone): ?>
                    <div class="phone-admin-row">
                        <input type="text" name="office_phones[]" value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>" placeholder="0467 228 5485" <?= $index === 0 ? 'required' : '' ?> aria-label="Office phone number <?= (int) $index + 1 ?>">
                        <button type="button" class="btn btn-outline btn-sm phone-remove" <?= count($officePhones) === 1 ? 'hidden' : '' ?>>Remove</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline btn-sm phone-add" data-list="office-phone-fields" <?= count($officePhones) >= 8 ? 'hidden' : '' ?>>+ Add office number</button>
        </div>

        <div class="field phone-admin-field">
            <label>Principal contact numbers</label>
            <p class="field-hint">Add the principal number parents should see. Leave this empty if you do not want to show a principal number.</p>
            <div class="phone-admin-list" id="principal-phone-fields">
                <?php foreach ($principalPhones as $index => $phone): ?>
                    <div class="phone-admin-row">
                        <input type="text" name="principal_phones[]" value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>" placeholder="Principal phone number" aria-label="Principal phone number <?= (int) $index + 1 ?>">
                        <button type="button" class="btn btn-outline btn-sm phone-remove" <?= count($principalPhones) === 1 && $phone === '' ? 'hidden' : '' ?>>Remove</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline btn-sm phone-add" data-list="principal-phone-fields" <?= count($principalPhones) >= 8 ? 'hidden' : '' ?>>+ Add principal number</button>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($info['email'], ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="field">
                <label for="office_days">Office days</label>
                <input type="text" id="office_days" name="office_days" value="<?= htmlspecialchars($info['office_days'], ENT_QUOTES, 'UTF-8') ?>" placeholder="Monday – Saturday" required>
            </div>
            <div class="field">
                <label for="office_hours">Office hours</label>
                <input type="text" id="office_hours" name="office_hours" value="<?= htmlspecialchars($info['office_hours'], ENT_QUOTES, 'UTF-8') ?>" placeholder="9:00 AM – 4:00 PM" required>
            </div>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Save Contact Info</button>
        </div>
    </form>
</div>

<script>
(function () {
    const maxPhones = 8;
    const lists = {
        'office-phone-fields': {
            name: 'office_phones[]',
            placeholder: '0467 228 5485',
            label: 'Office phone number',
            requiredFirst: true,
            keepEmptyRow: true
        },
        'principal-phone-fields': {
            name: 'principal_phones[]',
            placeholder: 'Principal phone number',
            label: 'Principal phone number',
            requiredFirst: false,
            keepEmptyRow: true
        }
    };

    function rows(list) {
        return Array.from(list.querySelectorAll('.phone-admin-row'));
    }

    function refresh(listId) {
        const list = document.getElementById(listId);
        const config = lists[listId];
        const addBtn = document.querySelector('.phone-add[data-list="' + listId + '"]');
        if (!list || !config) return;
        const items = rows(list);
        items.forEach(function (row, index) {
            const input = row.querySelector('input');
            const remove = row.querySelector('.phone-remove');
            if (input) {
                input.required = config.requiredFirst && index === 0;
                input.setAttribute('aria-label', config.label + ' ' + (index + 1));
            }
            if (remove) {
                const emptySingle = items.length === 1 && input && input.value.trim() === '' && !config.requiredFirst;
                remove.hidden = items.length === 1 && (config.requiredFirst || emptySingle);
            }
        });
        if (addBtn) addBtn.hidden = items.length >= maxPhones;
    }

    function addRow(listId, value) {
        const list = document.getElementById(listId);
        const config = lists[listId];
        if (!list || !config || rows(list).length >= maxPhones) return;
        const row = document.createElement('div');
        row.className = 'phone-admin-row';
        row.innerHTML = '<input type="text" name="' + config.name + '" placeholder="' + config.placeholder + '">' +
            '<button type="button" class="btn btn-outline btn-sm phone-remove">Remove</button>';
        const input = row.querySelector('input');
        if (input && value) input.value = value;
        list.appendChild(row);
        refresh(listId);
        if (input) input.focus();
    }

    document.querySelectorAll('.phone-add').forEach(function (button) {
        button.addEventListener('click', function () {
            addRow(button.getAttribute('data-list') || '', '');
        });
    });

    Object.keys(lists).forEach(function (listId) {
        const list = document.getElementById(listId);
        if (!list) return;
        list.addEventListener('click', function (event) {
            const button = event.target.closest('.phone-remove');
            if (!button) return;
            const row = button.closest('.phone-admin-row');
            const items = rows(list);
            if (!row) return;
            if (items.length === 1) {
                const input = row.querySelector('input');
                if (input && !lists[listId].requiredFirst) {
                    input.value = '';
                    refresh(listId);
                }
                return;
            }
            row.remove();
            refresh(listId);
        });
        refresh(listId);
    });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
