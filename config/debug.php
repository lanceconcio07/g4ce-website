<?php
// ─── DEBUG CONFIG ─────────────────────────────────────────────
// Set to false in production
define('DEBUG_MODE', false);

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/php_errors.log');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// ─── PHP DEBUG LOGGER ─────────────────────────────────────────
function debug_log($label, $data = null) {
    if (!defined('DEBUG_MODE') || !DEBUG_MODE) return;

    $log_file = __DIR__ . '/../logs/debug.log';
    $log_dir  = dirname($log_file);

    if (!is_dir($log_dir)) mkdir($log_dir, 0755, true);

    $timestamp = date('Y-m-d H:i:s');
    $caller    = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0];
    $file      = basename($caller['file'] ?? '');
    $line      = $caller['line'] ?? '?';

    $entry = "[{$timestamp}] [{$file}:{$line}] {$label}";
    if ($data !== null) {
        $entry .= ' => ' . (is_string($data) ? $data : json_encode($data, JSON_PRETTY_PRINT));
    }
    $entry .= PHP_EOL;

    file_put_contents($log_file, $entry, FILE_APPEND | LOCK_EX);
}

// ─── BROWSER CONSOLE LOGGER ───────────────────────────────────
function console_log($label, $data = null) {
    if (!defined('DEBUG_MODE') || !DEBUG_MODE) return;

    $json = $data !== null ? json_encode($data) : 'null';
    $label = addslashes($label);
    echo "<script>
      console.groupCollapsed('%c[G4CE Debug] {$label}', 'color:#00aaff;font-weight:700;');
      console.log(" . ($data !== null ? $json : "'(no data)'") . ");
      console.groupEnd();
    </script>";
}

// ─── QUERY DEBUGGER ───────────────────────────────────────────
function debug_query($sql, $params = []) {
    if (!defined('DEBUG_MODE') || !DEBUG_MODE) return;
    debug_log('SQL', ['query' => $sql, 'params' => $params]);
    console_log('SQL Query', ['query' => $sql, 'params' => $params]);
}

// ─── SESSION DEBUGGER ─────────────────────────────────────────
function debug_session() {
    if (!defined('DEBUG_MODE') || !DEBUG_MODE) return;
    console_log('SESSION', $_SESSION ?? []);
    debug_log('SESSION', $_SESSION ?? []);
}

// ─── REQUEST DEBUGGER ─────────────────────────────────────────
function debug_request() {
    if (!defined('DEBUG_MODE') || !DEBUG_MODE) return;
    $data = [
        'GET'    => $_GET,
        'POST'   => $_POST,
        'SERVER' => [
            'REQUEST_URI'    => $_SERVER['REQUEST_URI'] ?? '',
            'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'] ?? '',
            'HTTP_REFERER'   => $_SERVER['HTTP_REFERER'] ?? '',
        ]
    ];
    console_log('REQUEST', $data);
    debug_log('REQUEST', $data);
}
