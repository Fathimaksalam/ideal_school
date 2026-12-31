<?php
/**
 * Staff editor shown on the Teaching Staff and Non Teaching Staff admin pages.
 */

function staff_admin_render_panel(PDO $pdo, string $staffType, string $returnUrl): void
{
    require_once dirname(__DIR__, 2) . '/lib/staff.php';

    $isTeaching = $staffType === 'teaching';
    $editing = null;
    if (isset($_GET['staff_edit']) && ctype_digit((string) $_GET['staff_edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM staff_members WHERE id = ? AND staff_type = ?');
        $stmt->execute([(int) $_GET['staff_edit'], $staffType]);
        $editing = $stmt->fetch() ?: null;
    }

    $members = [];
    try {
        $stmt = $pdo->prepare('SELECT * FROM staff_members WHERE staff_type = ? ORDER BY sort_order ASC, id ASC');
        $stmt->execute([$staffType]);
        $members = $stmt->fetchAll();
    } catch (Throwable $e) {
        $members = [];
    }

    $groups = staff_group_by_section($members);
    $nextOrder = 0;
    foreach ($members as $member) {
        $nextOrder = max($nextOrder, (int) $member['sort_order']);
    }
    $nextOrder += 10;
    $formAction = '/admin/staff';
    $editBase = $returnUrl . '&staff_edit=';
    ?>
    <?php if (isset($_GET['staff_saved'])): ?>
        <div class="alert alert-success">Staff details saved.</div>
    <?php elseif (isset($_GET['staff_photo_removed'])): ?>
        <div class="alert alert-success">Photo removed. Save the staff member if you changed anything else.</div>
    <?php elseif (!empty($_GET['staff_error'])): ?>
        <div class="alert alert-error"><?= htmlspecialchars(substr((string) $_GET['staff_error'], 0, 180), ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div id="staff-form" class="card" <?= $editing ? 'style="border: 2px solid var(--gold);"' : '' ?>>
        <h2><?= $editing ? 'Edit staff member' : 'Add staff member' ?></h2>
        <p class="pe-hint">
            <?= $isTeaching
                ? 'Enter the staff name, qualification, and phone number.'
                : 'Enter the staff name, designation, and phone number.' ?>
        </p>

        <?php if ($editing && staff_photo_file($editing['photo_path'] ?? null)): ?>
            <div class="image-preview-wrap" id="staff-current-photo" style="margin-bottom: 1rem;">
                <img src="<?= htmlspecialchars($editing['photo_path'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($editing['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                     class="thumb"
                     style="width: 90px; height: 112px; object-fit: cover;">
                <button type="button" class="btn btn-danger btn-sm" id="staff-remove-photo" style="margin-top: 0.5rem;">Remove photo</button>
                <p class="pe-hint" id="staff-photo-removed-note" hidden>Photo will be removed when you save this staff member.</p>
            </div>
        <?php endif; ?>

        <div class="image-preview-wrap" id="staff-selected-photo" hidden style="margin-bottom: 1rem;">
            <img id="staff-selected-photo-img" alt="Selected photo" class="thumb" style="width: 90px; height: 112px; object-fit: cover;">
            <button type="button" class="btn btn-danger btn-sm" id="staff-clear-selected-photo" style="margin-top: 0.5rem;">Remove photo</button>
        </div>

        <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" enctype="multipart/form-data" id="staff-member-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
            <input type="hidden" name="remove_photo" id="staff-remove-photo-flag" value="0">
            <input type="hidden" name="staff_type" value="<?= htmlspecialchars($staffType, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="type" value="<?= htmlspecialchars($staffType, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="return" value="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($editing): ?>
                <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="field">
                    <label for="staff_full_name">Name</label>
                    <input type="text" id="staff_full_name" name="full_name" required value="<?= htmlspecialchars($editing['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <?php if ($isTeaching): ?>
                    <div class="field">
                        <label for="staff_qualification">Qualification</label>
                        <input type="text" id="staff_qualification" name="qualification" value="<?= htmlspecialchars($editing['qualification'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. B.Ed.">
                    </div>
                    <input type="hidden" name="designation" value="<?= htmlspecialchars($editing['designation'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <?php else: ?>
                    <div class="field">
                        <label for="staff_designation">Designation</label>
                        <input type="text" id="staff_designation" name="designation" required value="<?= htmlspecialchars($editing['designation'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. Accountant">
                    </div>
                <?php endif; ?>
                <div class="field">
                    <label for="staff_phone">Phone number</label>
                    <input type="text" id="staff_phone" name="phone" value="<?= htmlspecialchars($editing['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. 9400708951">
                </div>
                <div class="field">
                    <label for="staff_section">Section</label>
                    <input type="text" id="staff_section" name="section_name" value="<?= htmlspecialchars($editing['section_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= $isTeaching ? 'e.g. Kindergarten' : 'e.g. Office Staff' ?>">
                </div>
                <div class="field">
                    <label for="staff_photo"><?= $editing && !empty($editing['photo_path']) ? 'Replace photo (optional)' : 'Photo (optional)' ?></label>
                    <input type="file" id="staff_photo" name="photo" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="field">
                    <label for="staff_sort">Display order</label>
                    <input type="number" id="staff_sort" name="sort_order" value="<?= (int) ($editing['sort_order'] ?? $nextOrder) ?>">
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary"><?= $editing ? 'Save staff member' : 'Add staff member' ?></button>
                <?php if ($editing): ?>
                    <a href="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <script>
    (function () {
        const removeBtn = document.getElementById('staff-remove-photo');
        const flag = document.getElementById('staff-remove-photo-flag');
        const photoInput = document.getElementById('staff_photo');
        const current = document.getElementById('staff-current-photo');
        const note = document.getElementById('staff-photo-removed-note');
        const selected = document.getElementById('staff-selected-photo');
        const selectedImg = document.getElementById('staff-selected-photo-img');
        const clearSelected = document.getElementById('staff-clear-selected-photo');

        function showSelected(src) {
            if (!selected || !selectedImg) return;
            selectedImg.src = src;
            selected.hidden = false;
            selected.style.display = 'block';
            if (current) current.style.display = 'none';
        }

        function hideSelected() {
            if (selectedImg) selectedImg.removeAttribute('src');
            if (selected) {
                selected.hidden = true;
                selected.style.display = 'none';
            }
            if (current && flag && flag.value !== '1') current.style.display = '';
        }

        removeBtn?.addEventListener('click', function () {
            if (flag) flag.value = '1';
            if (current) {
                const img = current.querySelector('img');
                if (img) img.hidden = true;
            }
            removeBtn.hidden = true;
            removeBtn.style.display = 'none';
            if (note) note.hidden = false;
            if (photoInput) photoInput.value = '';
            hideSelected();
            if (current) current.style.display = '';
        });

        photoInput?.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) {
                hideSelected();
                return;
            }
            if (flag) flag.value = '0';
            const reader = new FileReader();
            reader.onload = function (event) {
                showSelected(event.target.result);
            };
            reader.readAsDataURL(file);
        });

        clearSelected?.addEventListener('click', function () {
            if (photoInput) photoInput.value = '';
            hideSelected();
        });
    })();
    </script>

    <div class="card">
        <h2><?= $isTeaching ? 'Teaching staff' : 'Non-teaching staff' ?> (<?= count($members) ?>)</h2>
        <?php if ($members === []): ?>
            <p class="pe-hint">No staff members added yet.</p>
        <?php else: ?>
            <?php foreach ($groups as $section => $sectionMembers): ?>
                <h3 class="staff-admin-section"><?= htmlspecialchars((string) $section, ENT_QUOTES, 'UTF-8') ?></h3>
                <div class="staff-admin-list">
                    <?php foreach ($sectionMembers as $member): ?>
                        <?php
                        $detail = $isTeaching
                            ? trim((string) $member['qualification'])
                            : trim((string) $member['designation']);
                        $phone = trim((string) $member['phone']);
                        ?>
                        <div class="staff-admin-row<?= !empty($member['is_active']) ? '' : ' is-hidden' ?>">
                            <div>
                                <strong><?= htmlspecialchars($member['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <div class="staff-admin-meta">
                                    <?= htmlspecialchars($detail !== '' ? $detail : ($isTeaching ? 'Qualification not added' : 'Designation not added'), ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($phone !== ''): ?>
                                        · <?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="actions">
                                <a class="btn btn-gold btn-sm" href="<?= htmlspecialchars($editBase . (int) $member['id'], ENT_QUOTES, 'UTF-8') ?>#staff-form">Edit</a>
                                <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int) $member['id'] ?>">
                                    <input type="hidden" name="return" value="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-outline btn-sm"><?= !empty($member['is_active']) ? 'Hide' : 'Show' ?></button>
                                </form>
                                <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Delete this staff member?');">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $member['id'] ?>">
                                    <input type="hidden" name="return" value="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php
}
