<?php
require_once '../config/debug.php';
if (!DEBUG_MODE) exit;

$logs = [
    __DIR__ . '/../logs/debug.log',
    __DIR__ . '/../logs/php_errors.log',
];

foreach ($logs as $f) {
    if (file_exists($f)) file_put_contents($f, '');
}

echo 'cleared';
