<?php
session_start();
require_once '../config/db.php';
require_once '../config/firebase_helper.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]); exit;
}

$user_id     = (string)$_SESSION['user_id'];
$other_id    = trim((string)($_GET['with'] ?? ''));
$last_id     = trim((string)($_GET['last_id'] ?? ''));

if (!$other_id) { echo json_encode([]); exit; }

$allMessages = getFirebaseDB()->getAll('messages');
$msgs = [];
if (is_array($allMessages)) {
    foreach ($allMessages as $id => $msg) {
        if (!is_array($msg)) {
            continue;
        }
        $sender = (string)($msg['sender_id'] ?? '');
        $receiver = (string)($msg['receiver_id'] ?? '');
        $isConversation =
            (($sender === $user_id && $receiver === $other_id) ||
             ($sender === $other_id && $receiver === $user_id));
        if (!$isConversation) {
            continue;
        }
        $msg['id'] = (string)($msg['id'] ?? $id);
        $msgs[] = $msg;
    }
}

usort($msgs, function ($a, $b) {
    return strtotime((string)($a['created_at'] ?? '0')) <=> strtotime((string)($b['created_at'] ?? '0'));
});

if ($last_id !== '') {
    $lastIndex = -1;
    foreach ($msgs as $index => $msg) {
        if ((string)$msg['id'] === $last_id) {
            $lastIndex = $index;
        }
    }
    if ($lastIndex >= 0) {
        $msgs = array_slice($msgs, $lastIndex + 1);
    }
}

$msgs = array_slice($msgs, -50);

// Mark as read
$toMark = getFirebaseDB()->getAll('messages');
if (is_array($toMark)) {
    foreach ($toMark as $id => $msg) {
        if (!is_array($msg)) {
            continue;
        }
        if ((string)($msg['receiver_id'] ?? '') === $user_id && (string)($msg['sender_id'] ?? '') === $other_id && empty($msg['is_read'])) {
            getFirebaseDB()->update('messages', (string)($msg['id'] ?? $id), ['is_read' => true]);
        }
    }
}

echo json_encode(array_map(fn($m) => [
    'id'         => (string)$m['id'],
    'sender_id'  => $m['sender_id'],
    'message'    => htmlspecialchars($m['message']),
    'name'       => '',
    'time'       => date('g:i A', strtotime($m['created_at'])),
    'mine'       => $m['sender_id'] == $user_id,
], $msgs));
