<?php
require_once '../config/db.php';
require_once '../config/firebase_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$first_name       = htmlspecialchars(trim($_POST['first_name'] ?? ''));
$last_name        = htmlspecialchars(trim($_POST['last_name'] ?? ''));
$email            = strtolower(filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL));
$phone            = htmlspecialchars(trim($_POST['phone'] ?? ''));
$password         = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if (!$first_name || !$last_name || !$email || !$password || $password !== $confirm_password) {
    header('Location: ../index.php?reg_error=invalid');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    header('Location: ../index.php?reg_error=invalid');
    exit;
}

// Check if email exists
$existingUser = FirebaseHelper::getUserByEmail($email);
if ($existingUser) {
    header('Location: ../index.php?reg_error=exists');
    exit;
}

// Create new user in Firebase
try {
    FirebaseHelper::createUser(
        $email,
        $password,
        $first_name,
        $last_name,
        'client',
        $phone
    );
    header('Location: ../index.php?reg_success=1');
} catch (Exception $e) {
    header('Location: ../index.php?reg_error=invalid');
}
exit;
