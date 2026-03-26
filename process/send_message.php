<?php
session_start();
require_once '../config/db.php';
require_once '../config/firebase_helper.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']); exit;
}

$message     = trim($_POST['message'] ?? '');
$receiver_id = trim((string)($_POST['receiver_id'] ?? ''));
$sender_id   = (string)$_SESSION['user_id'];

if (!$message || !$receiver_id) {
    echo json_encode(['error' => 'Invalid data']); exit;
}

$newId = FirebaseHelper::sendMessage($sender_id, $receiver_id, $message);
if (!$newId) {
    echo json_encode(['error' => 'Failed to send']); exit;
}

echo json_encode([
    'success'    => true,
    'id'         => $newId,
    'message'    => htmlspecialchars($message),
    'sender_id'  => $sender_id,
    'created_at' => date('g:i A'),
]);
