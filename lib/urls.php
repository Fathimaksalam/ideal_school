<?php
/**
 * Clean public URLs: drop .php from internal site links.
 */

function ideal_clean_url(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '' || str_starts_with($url, '//') || preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
        return $url;
    }

    if ($url === '/admin/index' || str_starts_with($url, '/admin/index.php') || str_starts_with($url, '/admin/index?') || str_starts_with($url, '/admin/index#')) {
        $url = '/admin' . substr($url, strlen('/admin/index'));
        if (str_starts_with($url, '/admin.php')) {
            $url = '/admin' . substr($url, strlen('/admin.php'));
        }
    }

    $cleaned = preg_replace('~^(/(?:admin|website)/[A-Za-z0-9_-]+)\.php(?=$|[/?#])~', '$1', $url);
    return is_string($cleaned) ? $cleaned : $url;
}
