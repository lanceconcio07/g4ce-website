<?php
if (!defined('DEBUG_MODE') || !DEBUG_MODE) return;

$log_file   = __DIR__ . '/../logs/debug.log';
$error_file = __DIR__ . '/../logs/php_errors.log';

// Last 20 lines of debug log
function tail_log($file, $lines = 20) {
    if (!file_exists($file)) return [];
    $all = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return array_slice($all, -$lines);
}

$debug_lines = tail_log($log_file);
$error_lines = tail_log($error_file);
?>

<div id="g4ce-debugbar" class="debugbar">
  <div class="debugbar-toggle" onclick="toggleDebugbar()">
    <span class="debugbar-dot"></span>
    <span>G4CE Debug</span>
    <span class="debugbar-counts">
      <?php if (!empty($error_lines)): ?>
        <span class="dbg-badge error"><?= count($error_lines) ?> errors</span>
      <?php endif; ?>
      <span class="dbg-badge info"><?= count($debug_lines) ?> logs</span>
    </span>
    <span id="debugbar-arrow">▲</span>
  </div>

  <div class="debugbar-body" id="debugbar-body">
    <div class="debugbar-tabs">
      <button class="dbg-tab active" onclick="showDbgTab('logs', this)">PHP Logs</button>
      <button class="dbg-tab" onclick="showDbgTab('errors', this)">PHP Errors</button>
      <button class="dbg-tab" onclick="showDbgTab('session', this)">Session</button>
      <button class="dbg-tab" onclick="showDbgTab('request', this)">Request</button>
      <button class="dbg-tab dbg-clear" onclick="clearLogs()">Clear Logs</button>
    </div>

    <!-- PHP Logs -->
    <div class="dbg-panel active" id="dbg-logs">
      <?php if (empty($debug_lines)): ?>
        <div class="dbg-empty">No debug logs yet. Use <code>debug_log('label', $data)</code></div>
      <?php else: foreach (array_reverse($debug_lines) as $line): ?>
        <div class="dbg-line"><?= htmlspecialchars($line) ?></div>
      <?php endforeach; endif; ?>
    </div>

    <!-- PHP Errors -->
    <div class="dbg-panel" id="dbg-errors">
      <?php if (empty($error_lines)): ?>
        <div class="dbg-empty">No PHP errors.</div>
      <?php else: foreach (array_reverse($error_lines) as $line): ?>
        <div class="dbg-line error"><?= htmlspecialchars($line) ?></div>
      <?php endforeach; endif; ?>
    </div>

    <!-- Session -->
    <div class="dbg-panel" id="dbg-session">
      <pre class="dbg-pre"><?= htmlspecialchars(json_encode($_SESSION ?? [], JSON_PRETTY_PRINT)) ?></pre>
    </div>

    <!-- Request -->
    <div class="dbg-panel" id="dbg-request">
      <pre class="dbg-pre"><?= htmlspecialchars(json_encode([
        'GET'    => $_GET,
        'POST'   => array_map(fn($v) => strlen($v) > 50 ? substr($v,0,50).'...' : $v, $_POST),
        'URI'    => $_SERVER['REQUEST_URI'] ?? '',
        'METHOD' => $_SERVER['REQUEST_METHOD'] ?? '',
      ], JSON_PRETTY_PRINT)) ?></pre>
    </div>
  </div>
</div>

<style>
.debugbar {
  position: fixed;
  bottom: 0; left: 0; right: 0;
  z-index: 99999;
  font-family: 'Consolas', 'Monaco', monospace;
  font-size: 12px;
  box-shadow: 0 -4px 24px rgba(0,0,0,0.3);
}

.debugbar-toggle {
  background: #0d1117;
  border-top: 2px solid #00aaff;
  color: #cdd9e5;
  padding: 8px 16px;
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  user-select: none;
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.5px;
}

.debugbar-dot {
  width: 8px; height: 8px;
  border-radius: 50%;
  background: #00aaff;
  box-shadow: 0 0 6px #00aaff;
  flex-shrink: 0;
}

.debugbar-counts { margin-left: auto; display: flex; gap: 6px; }

.dbg-badge {
  padding: 2px 8px;
  border-radius: 10px;
  font-size: 10px;
  font-weight: 700;
}

.dbg-badge.error { background: rgba(255,80,80,0.2); color: #ff6b6b; border: 1px solid rgba(255,80,80,0.3); }
.dbg-badge.info  { background: rgba(0,168,255,0.15); color: #00aaff; border: 1px solid rgba(0,168,255,0.3); }

#debugbar-arrow { font-size: 10px; color: #555; }

.debugbar-body {
  background: #0d1117;
  border-top: 1px solid #21262d;
  display: none;
  max-height: 280px;
  overflow: hidden;
  flex-direction: column;
}

.debugbar-body.open { display: flex; }

.debugbar-tabs {
  display: flex;
  gap: 0;
  background: #161b22;
  border-bottom: 1px solid #21262d;
  flex-shrink: 0;
}

.dbg-tab {
  background: none;
  border: none;
  color: #8b949e;
  padding: 8px 16px;
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
  font-family: inherit;
  border-bottom: 2px solid transparent;
  transition: all 0.15s;
}

.dbg-tab:hover { color: #cdd9e5; }
.dbg-tab.active { color: #00aaff; border-bottom-color: #00aaff; }
.dbg-tab.dbg-clear { margin-left: auto; color: #ff6b6b; }
.dbg-tab.dbg-clear:hover { color: #ff4444; }

.dbg-panel {
  display: none;
  overflow-y: auto;
  max-height: 230px;
  padding: 8px 0;
}

.dbg-panel.active { display: block; }

.dbg-line {
  padding: 4px 16px;
  color: #8b949e;
  border-bottom: 1px solid #161b22;
  line-height: 1.5;
  white-space: pre-wrap;
  word-break: break-all;
}

.dbg-line:hover { background: #161b22; color: #cdd9e5; }
.dbg-line.error { color: #ff6b6b; }

.dbg-empty {
  padding: 20px 16px;
  color: #484f58;
  font-style: italic;
}

.dbg-empty code {
  background: #161b22;
  padding: 2px 6px;
  border-radius: 4px;
  color: #00aaff;
}

.dbg-pre {
  margin: 0;
  padding: 12px 16px;
  color: #8b949e;
  white-space: pre-wrap;
  word-break: break-all;
  line-height: 1.6;
}
</style>

<script>
function toggleDebugbar() {
  const body  = document.getElementById('debugbar-body');
  const arrow = document.getElementById('debugbar-arrow');
  const open  = body.classList.toggle('open');
  arrow.textContent = open ? '▼' : '▲';
}

function showDbgTab(name, btn) {
  document.querySelectorAll('.dbg-tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.dbg-panel').forEach(p => p.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById('dbg-' + name).classList.add('active');
}

function clearLogs() {
  fetch('process/clear_logs.php').then(() => location.reload());
}
</script>
