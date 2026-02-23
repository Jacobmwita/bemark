<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';
if (!empty($_SESSION['user_id'])) {
    logActivity($pdo, 'User logged out', 'Auth', 'Logout: ' . ($_SESSION['username'] ?? ''));
}
session_destroy();
header('Location: index.php');
exit;
