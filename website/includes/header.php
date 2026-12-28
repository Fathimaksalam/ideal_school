<?php
/**
 * Shared public website header.
 * Expects $school (array from config/school.php) and optional $pageTitle (string).
 */
$title = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' | ' . $school['name']
    : $school['name'] . ' | ' . $school['location'];

if (!isset($pdo)) {
    require_once dirname(__DIR__, 2) . '/config/db.php';
}

require_once dirname(__DIR__, 2) . '/lib/contact_info.php';
$school = school_apply_contact($school, $pdo ?? null);

if (!isset($academicItems)) {
    $academicItems = [];
    if (!function_exists('academic_public_url')) {
        require_once dirname(__DIR__, 2) . '/lib/academics.php';
    }
    if (!empty($pdo)) {
        try {
            $academicItems = $pdo->query("
                SELECT id, title, slug, icon_path, item_type, link_url, document_path
                FROM academic_items
                WHERE is_active = 1
                ORDER BY sort_order ASC, id ASC
            ")->fetchAll();
        } catch (Throwable $e) {
            $academicItems = [];
        }
    }
}

if (!isset($aboutItems)) {
    $aboutItems = [];
    if (!function_exists('about_public_url')) {
        require_once dirname(__DIR__, 2) . '/lib/about.php';
    }
    if (!empty($pdo)) {
        try {
            $aboutItems = about_mega_menu_items($pdo);
        } catch (Throwable $e) {
            $aboutItems = [];
        }
    }
}

if (!isset($facilityItems)) {
    $facilityItems = [];
    if (!function_exists('facility_public_url')) {
        require_once dirname(__DIR__, 2) . '/lib/facilities.php';
    }
    if (!empty($pdo)) {
        try {
            $facilityItems = $pdo->query("
                SELECT id, title, slug
                FROM facility_items
                WHERE is_active = 1
                ORDER BY sort_order ASC, id ASC
            ")->fetchAll();
        } catch (Throwable $e) {
            $facilityItems = [];
        }
    }
}

$requestPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
$aboutCurrent = (bool) preg_match('#/website/about(/|\.php)#i', $requestPath)
    || str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/website/about.php');
$academicCurrent = str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/website/academic.php');
$facilityCurrent = str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/website/facility.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <meta name="theme-color" content="#00264a">
    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= htmlspecialchars($school['favicon'] ?? '/media/logo/favicon-32.png', ENT_QUOTES, 'UTF-8') ?>">
    <link rel="icon" type="image/png" sizes="48x48" href="/media/logo/favicon-48.png">
    <link rel="apple-touch-icon" href="/media/logo/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500..700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/website/assets/css/style.css?v=20261228facilities">
</head>
<body>

<div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>

<header class="site-header">
    <div class="container header-inner">
        <a href="/" class="brand" aria-label="<?= htmlspecialchars($school['name'], ENT_QUOTES, 'UTF-8') ?>">
            <img src="<?= htmlspecialchars($school['logo'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($school['name'], ENT_QUOTES, 'UTF-8') ?>" class="brand-logo">
        </a>

        <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="siteNav">
            <span class="nav-toggle-bar" aria-hidden="true"></span>
            <span class="nav-toggle-bar" aria-hidden="true"></span>
            <span class="nav-toggle-bar" aria-hidden="true"></span>
        </button>

        <nav class="site-nav" id="siteNav" aria-label="Main navigation">
            <a href="/">Home</a>
            <?php if (!empty($aboutItems)): ?>
                <div class="nav-dropdown<?= $aboutCurrent ? ' is-current' : '' ?>">
                    <button type="button" class="nav-dropdown-toggle" aria-expanded="false" aria-haspopup="true">
                        About
                        <span class="nav-caret" aria-hidden="true"></span>
                    </button>
                    <div class="nav-mega" role="menu">
                        <div class="nav-mega-grid">
                            <?php foreach ($aboutItems as $aboutItem): ?>
                                <a class="nav-mega-item"
                                   href="<?= htmlspecialchars(about_public_url($aboutItem), ENT_QUOTES, 'UTF-8') ?>"
                                   role="menuitem">
                                    <span class="nav-mega-icon">
                                        <?= about_icon_html($aboutItem['slug'] ?? '') ?>
                                    </span>
                                    <span class="nav-mega-label"><?= htmlspecialchars($aboutItem['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="/#about">About</a>
            <?php endif; ?>
            <?php if (!empty($academicItems)): ?>
                <div class="nav-dropdown<?= $academicCurrent ? ' is-current' : '' ?>">
                    <button type="button" class="nav-dropdown-toggle" aria-expanded="false" aria-haspopup="true">
                        Academics
                        <span class="nav-caret" aria-hidden="true"></span>
                    </button>
                    <div class="nav-mega" role="menu">
                        <div class="nav-mega-grid">
                            <?php foreach ($academicItems as $academicItem): ?>
                                <a class="nav-mega-item"
                                   href="<?= htmlspecialchars(academic_public_url($academicItem), ENT_QUOTES, 'UTF-8') ?>"
                                   role="menuitem">
                                    <span class="nav-mega-icon">
                                        <?= academic_icon_html($academicItem['slug'] ?? '') ?>
                                    </span>
                                    <span class="nav-mega-label"><?= htmlspecialchars($academicItem['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <a href="/website/admissions">Admissions</a>
            <a href="/website/events">Events</a>
            <a href="/website/gallery">Gallery</a>
            <?php if (!empty($facilityItems)): ?>
                <div class="nav-dropdown<?= $facilityCurrent ? ' is-current' : '' ?>">
                    <button type="button" class="nav-dropdown-toggle" aria-expanded="false" aria-haspopup="true">
                        Facilities
                        <span class="nav-caret" aria-hidden="true"></span>
                    </button>
                    <div class="nav-mega" role="menu">
                        <div class="nav-mega-grid">
                            <?php foreach ($facilityItems as $facilityItem): ?>
                                <a class="nav-mega-item"
                                   href="<?= htmlspecialchars(facility_public_url($facilityItem), ENT_QUOTES, 'UTF-8') ?>"
                                   role="menuitem">
                                    <span class="nav-mega-icon">
                                        <?= facility_icon_html($facilityItem['slug'] ?? '') ?>
                                    </span>
                                    <span class="nav-mega-label"><?= htmlspecialchars($facilityItem['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <a href="/#facilities">Facilities</a>
            <?php endif; ?>
            <a href="/#achievements">Achievements</a>
            <a href="/website/contact" class="nav-cta">Contact</a>
        </nav>
    </div>
</header>

<main>
