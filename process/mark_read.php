<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$db   = getDB();
$stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);

// Go back to previous page
$ref = $_SERVER['HTTP_REFERER'] ?? '../index.php';
header('Location: ' . $ref);
exit;
