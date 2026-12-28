<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/../lib/about.php';
require __DIR__ . '/includes/page_admin.php';

page_admin_run($pdo, 'about');
