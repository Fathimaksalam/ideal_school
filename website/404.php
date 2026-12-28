<?php
/**
 * Standalone fallback page for unknown URLs.
 */
http_response_code(404);

$school = require dirname(__DIR__) . '/config/school.php';
$requestPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
$isAdminPath = (bool) preg_match('#^/admin(?:/|$)#i', $requestPath);
$homeHref = $isAdminPath ? '/admin' : '/';
$homeLabel = $isAdminPath ? 'Back to Dashboard' : 'Back to Home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <title>Page Not Found | <?= htmlspecialchars($school['name'], ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= htmlspecialchars($school['favicon'] ?? '/media/logo/favicon-32.png', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="apple-touch-icon" href="/media/logo/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500..700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/website/assets/css/style.css?v=20261228facilities">
</head>
<body class="lost-page">
    <main class="lost-screen">
        <p class="lost-brand"><?= htmlspecialchars($school['name'], ENT_QUOTES, 'UTF-8') ?></p>

        <div class="lost-stage" aria-hidden="true">
            <span class="lost-digits">404</span>
            <svg class="lost-mark" viewBox="0 0 220 220" role="img">
                <circle cx="110" cy="110" r="78" fill="#fffdf8" stroke="#c9a227" stroke-width="2.4"/>
                <circle cx="110" cy="110" r="69" fill="none" stroke="#00264a" stroke-width="1" opacity="0.18"/>
                <path d="M58 86c16-8 32-8 52 2 20-10 36-10 52-2v58c-16-8-32-8-52 2-20-10-36-10-52-2V86Z" fill="#f7f1e4" stroke="#00264a" stroke-width="2.6" stroke-linejoin="round"/>
                <path d="M110 88v58" fill="none" stroke="#00264a" stroke-width="2.2"/>
                <path d="M70 100h28M70 112h28M70 124h22" fill="none" stroke="#8aa0b8" stroke-width="2" stroke-linecap="round"/>
                <path d="M122 100h28M122 112h28M122 124h22" fill="none" stroke="#8aa0b8" stroke-width="2" stroke-linecap="round"/>
                <path d="M132 78v28l8-6 8 6V78" fill="#ffb900" stroke="#c49200" stroke-width="1.2" stroke-linejoin="round"/>
            </svg>
        </div>

        <h1>This page could not be found</h1>
        <p class="lost-copy">The address may be outdated, or the page may have moved. Let’s take you back to a familiar place.</p>

        <div class="lost-actions">
            <a class="lost-home" href="<?= htmlspecialchars($homeHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($homeLabel, ENT_QUOTES, 'UTF-8') ?></a>
            <?php if (!$isAdminPath): ?>
                <a class="lost-contact" href="/website/contact">Contact the school</a>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
