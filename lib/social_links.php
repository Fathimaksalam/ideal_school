<?php
/**
 * Footer social media links.
 */

function social_platforms(): array
{
    return [
        'facebook'  => 'Facebook',
        'instagram' => 'Instagram',
        'youtube'   => 'YouTube',
        'whatsapp'  => 'WhatsApp',
    ];
}

function social_normalize_url(string $url): string|false|null
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }

    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }

    $scheme = strtolower((string) (parse_url($url, PHP_URL_SCHEME) ?? ''));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return false;
    }

    return $url;
}

function social_all_links(PDO $pdo): array
{
    return $pdo->query("
        SELECT id, platform, label, url, sort_order, is_active
        FROM social_links
        ORDER BY sort_order ASC, id ASC
    ")->fetchAll();
}

function social_public_links(?PDO $pdo): array
{
    if (!$pdo) {
        return [];
    }

    try {
        $rows = $pdo->query("
            SELECT platform, label, url
            FROM social_links
            WHERE is_active = 1
              AND url IS NOT NULL
              AND url <> ''
            ORDER BY sort_order ASC, id ASC
        ")->fetchAll();
    } catch (Throwable $e) {
        return [];
    }

    $links = [];
    foreach ($rows as $row) {
        $url = social_normalize_url((string) $row['url']);
        if (!is_string($url)) {
            continue;
        }
        $links[] = [
            'platform' => (string) $row['platform'],
            'label'    => (string) $row['label'],
            'url'      => $url,
        ];
    }

    return $links;
}

function social_icon_svg(string $platform): string
{
    $icons = [
        'facebook' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M14.5 8.5V6.8c0-.7.5-1.3 1.2-1.3H17V3h-2.2C12.6 3 11 4.6 11 6.8v1.7H9v2.7h2V21h3.2v-9.8h2.3l.5-2.7h-2.8z"/></svg>',
        'instagram' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8 3h8a5 5 0 0 1 5 5v8a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5V8a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v8a3 3 0 0 0 3 3h8a3 3 0 0 0 3-3V8a3 3 0 0 0-3-3H8zm9.2 1.3a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 0 1 0-2.2zM12 8.2A3.8 3.8 0 1 1 8.2 12 3.8 3.8 0 0 1 12 8.2zm0 2A1.8 1.8 0 1 0 13.8 12 1.8 1.8 0 0 0 12 10.2z"/></svg>',
        'youtube' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M23 12.2s0-3.2-.4-4.6c-.2-.9-.9-1.6-1.8-1.8C18.5 5.4 12 5.4 12 5.4s-6.5 0-8.8.4c-.9.2-1.6.9-1.8 1.8C1 9 1 12.2 1 12.2s0 3.2.4 4.6c.2.9.9 1.6 1.8 1.8 2.3.4 8.8.4 8.8.4s6.5 0 8.8-.4c.9-.2 1.6-.9 1.8-1.8.4-1.4.4-4.6.4-4.6zM9.8 15.5v-6.6l6.2 3.3-6.2 3.3z"/></svg>',
        'whatsapp' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2.2A9.7 9.7 0 0 0 3.4 16.7L2 22l5.5-1.4A9.7 9.7 0 1 0 12 2.2zm0 17.7a8 8 0 0 1-4.1-1.1l-.3-.2-3.2.8.9-3.1-.2-.3A8 8 0 1 1 12 19.9zm4.4-6c-.2-.1-1.4-.7-1.6-.8s-.4-.1-.5.1-.6.8-.8 1-.3.2-.5.1a6.5 6.5 0 0 1-1.9-1.2 7.2 7.2 0 0 1-1.3-1.7c-.1-.2 0-.4.1-.5l.4-.4.2-.3a.5.5 0 0 0 0-.4c0-.1-.5-1.3-.7-1.7s-.4-.4-.5-.4h-.5a1 1 0 0 0-.7.3 2.9 2.9 0 0 0-.9 2.1 5 5 0 0 0 1.1 2.7 11.5 11.5 0 0 0 4.4 3.9 5 5 0 0 0 2.3.6 2.8 2.8 0 0 0 1.8-.8 2.3 2.3 0 0 0 .5-1.6c0-.2-.2-.3-.4-.4z"/></svg>',
    ];

    return $icons[$platform] ?? '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8" fill="currentColor"/></svg>';
}
