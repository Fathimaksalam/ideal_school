<?php
/**
 * Current-image preview with Remove button (separate POST).
 *
 * Expects:
 * - $imagePreviewSrc (string|null)
 * - $imagePreviewAlt (string)
 * - $imagePreviewStyle (string) optional inline styles for <img>
 * - $removeActionUrl (string) form action URL
 * - $removeHiddenFields (array) name => value, must include action=remove_image and id
 * - $imagePreviewLabel (string) optional, default "Current Image"
 */
$imagePreviewSrc = $imagePreviewSrc ?? null;
$imagePreviewAlt = $imagePreviewAlt ?? 'Preview';
$imagePreviewStyle = $imagePreviewStyle ?? 'width: 200px; height: 115px;';
$removeActionUrl = $removeActionUrl ?? '';
$removeHiddenFields = $removeHiddenFields ?? [];
$imagePreviewLabel = $imagePreviewLabel ?? 'Current Image';

if (empty($imagePreviewSrc) || $removeActionUrl === '') {
    return;
}
?>
<div id="imagePreviewWrap" class="image-preview-wrap" style="margin-bottom: 1rem;">
    <p style="font-size: 0.82rem; font-weight: 600; color: var(--muted); margin: 0 0 0.4rem;"><?= htmlspecialchars($imagePreviewLabel, ENT_QUOTES, 'UTF-8') ?>:</p>
    <div style="display: flex; align-items: flex-end; gap: 0.85rem; flex-wrap: wrap;">
        <img id="imagePreview"
             src="<?= htmlspecialchars($imagePreviewSrc, ENT_QUOTES, 'UTF-8') ?>"
             alt="<?= htmlspecialchars($imagePreviewAlt, ENT_QUOTES, 'UTF-8') ?>"
             class="thumb"
             style="<?= htmlspecialchars($imagePreviewStyle, ENT_QUOTES, 'UTF-8') ?>">
        <form method="post" action="<?= htmlspecialchars($removeActionUrl, ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Remove this image? You can upload a new one after.');" style="margin:0;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <?php foreach ($removeHiddenFields as $name => $value): ?>
                <input type="hidden" name="<?= htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?>">
            <?php endforeach; ?>
            <button type="submit" class="btn btn-danger btn-sm">Remove Image</button>
        </form>
    </div>
    <p style="margin: 0.45rem 0 0; color: var(--muted); font-size: 0.82rem;">Remove the current image, then use the file field below to add a new one.</p>
</div>
