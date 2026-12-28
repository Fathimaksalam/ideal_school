<?php
require __DIR__ . '/includes/auth.php';
require_admin();
require __DIR__ . '/../lib/facilities.php';
require __DIR__ . '/includes/page_admin.php';

page_admin_run($pdo, 'facility');
