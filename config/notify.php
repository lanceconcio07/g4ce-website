<?php
require_once __DIR__ . '/db.php';

function sendNotification($user_id, $title, $message, $link = '#') {
    $db   = getDB();
    $stmt = $db->prepare('INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$user_id, $title, $message, $link]);
}

function notifyAdmins($title, $message, $link = '#') {
    $db    = getDB();
    $admins = $db->query('SELECT id FROM users WHERE role = "admin"')->fetchAll();
    foreach ($admins as $admin) {
        sendNotification($admin['id'], $title, $message, $link);
    }
}
