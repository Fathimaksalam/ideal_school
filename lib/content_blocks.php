<?php
/**
 * Structured content blocks for About & Academics pages.
 */

function content_block_types(): array
{
    return [
        'heading'    => 'Heading',
        'subheading' => 'Subheading',
        'paragraph'  => 'Paragraph',
        'table'      => 'Table',
        'image'      => 'Image',
    ];
}

function content_blocks_load(PDO $pdo, string $ownerType, int $ownerId): array
{
    $stmt = $pdo->prepare('
        SELECT * FROM content_blocks
        WHERE owner_type = ? AND owner_id = ?
        ORDER BY sort_order ASC, id ASC
    ');
    $stmt->execute([$ownerType, $ownerId]);
    return $stmt->fetchAll();
}

function content_blocks_delete_owner(PDO $pdo, string $ownerType, int $ownerId): void
{
    $blocks = content_blocks_load($pdo, $ownerType, $ownerId);
    foreach ($blocks as $block) {
        content_block_delete_media($block['image_path'] ?? null);
    }
    $pdo->prepare('DELETE FROM content_blocks WHERE owner_type = ? AND owner_id = ?')
        ->execute([$ownerType, $ownerId]);
}

function content_block_delete_media(?string $webPath): void
{
    if (!$webPath) {
        return;
    }
    $full = dirname(__DIR__) . $webPath;
    if (is_file($full)) {
        @unlink($full);
    }
}

function content_blocks_render(array $blocks, ?string $fallbackBody = null): string
{
    if (empty($blocks)) {
        if ($fallbackBody !== null && trim($fallbackBody) !== '') {
            return '<div class="cms-block cms-paragraph">' . nl2br(htmlspecialchars($fallbackBody, ENT_QUOTES, 'UTF-8')) . '</div>';
        }
        return '';
    }

    $html = '';
    foreach ($blocks as $block) {
        $type = $block['block_type'] ?? 'paragraph';
        $text = (string) ($block['content_text'] ?? '');

        if ($type === 'heading') {
            $html .= '<h3 class="cms-block cms-heading">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</h3>';
            continue;
        }
        if ($type === 'subheading') {
            $html .= '<h4 class="cms-block cms-subheading">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</h4>';
            continue;
        }
        if ($type === 'paragraph') {
            $html .= '<div class="cms-block cms-paragraph">' . nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8')) . '</div>';
            continue;
        }
        if ($type === 'image' && !empty($block['image_path'])) {
            $caption = $text;
            $html .= '<figure class="cms-block cms-image">';
            $html .= '<img src="' . htmlspecialchars($block['image_path'], ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($caption !== '' ? $caption : 'Content image', ENT_QUOTES, 'UTF-8') . '">';
            if ($caption !== '') {
                $html .= '<figcaption>' . htmlspecialchars($caption, ENT_QUOTES, 'UTF-8') . '</figcaption>';
            }
            $html .= '</figure>';
            continue;
        }
        if ($type === 'table') {
            $data = json_decode((string) ($block['content_json'] ?? ''), true);
            if (!is_array($data)) {
                continue;
            }
            $headers = $data['headers'] ?? [];
            $rows = $data['rows'] ?? [];
            $html .= '<div class="cms-block cms-table-wrap"><table class="cms-table">';
            if (!empty($headers)) {
                $html .= '<thead><tr>';
                foreach ($headers as $h) {
                    $html .= '<th>' . htmlspecialchars((string) $h, ENT_QUOTES, 'UTF-8') . '</th>';
                }
                $html .= '</tr></thead>';
            }
            $html .= '<tbody>';
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $html .= '<tr>';
                foreach ($row as $cell) {
                    $html .= '<td>' . htmlspecialchars((string) $cell, ENT_QUOTES, 'UTF-8') . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table></div>';
        }
    }

    return $html;
}
