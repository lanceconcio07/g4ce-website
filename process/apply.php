<?php
require_once '../config/db.php';
require_once '../config/notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../careers.php');
    exit;
}

function clean($d) { return htmlspecialchars(strip_tags(trim($d))); }

$first_name   = clean($_POST['first_name'] ?? '');
$last_name    = clean($_POST['last_name'] ?? '');
$email        = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$phone        = clean($_POST['phone'] ?? '');
$position     = clean($_POST['position'] ?? '');
$experience   = clean($_POST['experience'] ?? '');
$cover_letter = clean($_POST['cover_letter'] ?? '');

if (!$first_name || !$last_name || !$email || !$position || !$experience) {
    header('Location: ../careers.php?error=missing_fields#apply-form');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../careers.php?error=invalid_email#apply-form');
    exit;
}

// Handle resume upload
$resume_path = '';
if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
    $mime    = mime_content_type($_FILES['resume']['tmp_name']);

    if (!in_array($mime, $allowed) || $_FILES['resume']['size'] > 5 * 1024 * 1024) {
        header('Location: ../careers.php?error=invalid_file#apply-form');
        exit;
    }

    $upload_dir = __DIR__ . '/../uploads/resumes/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

    $ext         = pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION);
    $filename    = uniqid('resume_') . '.' . $ext;
    $resume_path = 'uploads/resumes/' . $filename;
    move_uploaded_file($_FILES['resume']['tmp_name'], $upload_dir . $filename);
}

$db   = getDB();
$stmt = $db->prepare('INSERT INTO applications (first_name, last_name, email, phone, position, experience, resume_path, cover_letter) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$first_name, $last_name, $email, $phone, $position, $experience, $resume_path, $cover_letter]);

// Notify admins
notifyAdmins(
    'New Job Application',
    "{$first_name} {$last_name} applied for {$position}.",
    'admin/dashboard.php'
);

header('Location: ../careers.php?success=1#apply-form');
exit;
