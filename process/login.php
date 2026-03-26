<?php
session_start();
require_once '../config/db.php';
require_once '../config/firebase_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$email    = strtolower(filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL));
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    header('Location: ../index.php?login_error=1');
    exit;
}

// Get user by email from Firebase
$user = FirebaseHelper::getUserByEmail($email);

if ($user && password_verify($password, $user['password'])) {
    // Bootstrap: if no admin exists yet, promote this first valid user.
    if (($user['role'] ?? 'client') !== 'admin') {
        $db = getDB();
        $adminCount = (int)$db->query('SELECT COUNT(*) FROM users WHERE role = "admin"')->fetchColumn();
        if ($adminCount === 0 && !empty($user['id'])) {
            $db->prepare('UPDATE users SET role = ? WHERE id = ?')->execute(['admin', $user['id']]);
            $user['role'] = 'admin';
        }
    }

    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_role']  = $user['role'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name']  = $user['first_name'] . ' ' . $user['last_name'];

    if ($user['role'] === 'admin') {
        header('Location: ../admin/dashboard.php');
    } else {
        // Client — just go back to homepage
        header('Location: ../index.php');
    }
    exit;
}

header('Location: ../index.php?login_error=1');
exit;
