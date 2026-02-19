<?php
/**
 * Admin Logout
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/Auth.php';

$auth = new Auth();
$auth->logout();

header('Location: login.php?logged_out=1');
exit;

