<?php
/**
 * Shared Admin Panel header & sidebar.
 * Expects $adminPage (string: 'dashboard' | 'banners' | 'notices') and $adminTitle (string).
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($adminTitle ?? 'Admin Panel', ENT_QUOTES, 'UTF-8') ?> — Ideal School Admin</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/media/logo/favicon-32.png">
    <link rel="apple-touch-icon" href="/media/logo/apple-touch-icon.png">
    <link rel="stylesheet" href="/admin/assets/admin.css?v=20261230staffphoto">
</head>
<body>
<div class="admin-layout">
    <aside class="admin-sidebar">
        <div class="admin-brand">
            <img src="/media/logo/ideal_school_logo.png" alt="Ideal English Medium School">
            <small>Admin Panel</small>
        </div>

        <nav class="admin-nav">
            <a href="/admin" class="<?= ($adminPage ?? '') === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="/admin/banners" class="<?= ($adminPage ?? '') === 'banners' ? 'active' : '' ?>">Hero Banners</a>
            <a href="/admin/page_banners" class="<?= ($adminPage ?? '') === 'page_banners' ? 'active' : '' ?>">Page Banners</a>
            <a href="/admin/notices" class="<?= ($adminPage ?? '') === 'notices' ? 'active' : '' ?>">Scrolling Notices</a>
            <a href="/admin/announcements" class="<?= ($adminPage ?? '') === 'announcements' ? 'active' : '' ?>">Announcements</a>
            <a href="/admin/leadership" class="<?= ($adminPage ?? '') === 'leadership' ? 'active' : '' ?>">Leadership Desk</a>
            <a href="/admin/staff" class="<?= ($adminPage ?? '') === 'staff' ? 'active' : '' ?>">Staff Directory</a>
            <a href="/admin/events" class="<?= ($adminPage ?? '') === 'events' ? 'active' : '' ?>">Upcoming Events</a>
            <a href="/admin/achievements" class="<?= ($adminPage ?? '') === 'achievements' ? 'active' : '' ?>">Achievements</a>
            <a href="/admin/star_of_month" class="<?= ($adminPage ?? '') === 'star_of_month' ? 'active' : '' ?>">Star of the Month</a>
            <a href="/admin/gallery" class="<?= ($adminPage ?? '') === 'gallery' ? 'active' : '' ?>">Photo Gallery</a>
            <a href="/admin/about" class="<?= ($adminPage ?? '') === 'about' ? 'active' : '' ?>">About Menu</a>
            <a href="/admin/academics" class="<?= ($adminPage ?? '') === 'academics' ? 'active' : '' ?>">Academics Menu</a>
            <a href="/admin/facilities" class="<?= ($adminPage ?? '') === 'facilities' ? 'active' : '' ?>">Facilities Menu</a>
            <a href="/admin/enquiries" class="<?= ($adminPage ?? '') === 'enquiries' ? 'active' : '' ?>">Admission Enquiries</a>
            <a href="/admin/messages" class="<?= ($adminPage ?? '') === 'messages' ? 'active' : '' ?>">Contact Messages</a>
            <a href="/admin/social_links" class="<?= ($adminPage ?? '') === 'social_links' ? 'active' : '' ?>">Social Links</a>
            <a href="/admin/contact_info" class="<?= ($adminPage ?? '') === 'contact_info' ? 'active' : '' ?>">Contact Info</a>
            <a href="/admin/account" class="<?= ($adminPage ?? '') === 'account' ? 'active' : '' ?>">Change Password</a>
        </nav>

        <div class="admin-sidebar-footer">
            <?php
            $adminProfile = admin_profile();
            $adminUsername = $adminProfile['username'] !== '' ? $adminProfile['username'] : 'admin';
            $adminRole = $adminProfile['name'] !== '' ? $adminProfile['name'] : 'School Admin';
            $adminInitial = strtoupper(substr($adminUsername, 0, 1));
            ?>
            <a class="admin-side-btn admin-view-site" href="/" target="_blank" rel="noopener">View Website</a>
            <div class="admin-user-card">
                <span class="admin-user-avatar" aria-hidden="true"><?= htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8') ?></span>
                <div class="admin-user-meta">
                    <strong><?= htmlspecialchars($adminUsername, ENT_QUOTES, 'UTF-8') ?></strong>
                    <span><?= htmlspecialchars($adminRole, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <a class="admin-user-logout" href="/admin/logout" aria-label="Logout" title="Logout">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M10 5H6.8A1.8 1.8 0 0 0 5 6.8v10.4A1.8 1.8 0 0 0 6.8 19H10" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        <path d="M10 12h9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        <path d="M16 8.5 19.5 12 16 15.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>
        </div>
    </aside>

    <main class="admin-main">
