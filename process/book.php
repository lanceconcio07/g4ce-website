<?php
session_start();
require_once '../config/db.php';
require_once '../config/notify.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../booking.php');
    exit;
}

function clean($d) { return htmlspecialchars(strip_tags(trim($d))); }

$full_name      = clean($_POST['full_name'] ?? '');
$company        = clean($_POST['company'] ?? '');
$email          = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
$phone          = clean($_POST['phone'] ?? '');
$service        = clean($_POST['service'] ?? '');
$preferred_date = clean($_POST['preferred_date'] ?? '');
$preferred_time = clean($_POST['preferred_time'] ?? '');
$message        = clean($_POST['message'] ?? '');
$user_id        = $_SESSION['user_id'] ?? null;

if (!$full_name || !$email || !$service || !$preferred_date || !$preferred_time) {
    header('Location: ../booking.php?error=missing_fields');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../booking.php?error=invalid_email');
    exit;
}

$db   = getDB();
$stmt = $db->prepare('INSERT INTO bookings (user_id, full_name, company, email, phone, service, preferred_date, preferred_time, message) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$user_id, $full_name, $company, $email, $phone, $service, $preferred_date, $preferred_time, $message]);

// Notify admins
notifyAdmins(
    'New Booking Request',
    "{$full_name} booked a consultation for {$service} on {$preferred_date}.",
    'admin/dashboard.php'
);

// Notify client if logged in
if ($user_id) {
    sendNotification($user_id, 'Booking Submitted', "Your consultation for {$service} on {$preferred_date} has been received.", 'client/dashboard.php');
}

header('Location: ../booking.php?success=1');
exit;
