<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php'); exit;
}
require_once '../config/db.php';
$db = getDB();

// Get all clients who have sent messages
$clients = $db->query('
    SELECT DISTINCT u.id, u.first_name, u.last_name, u.email,
    (SELECT COUNT(*) FROM messages WHERE sender_id = u.id AND receiver_id = ' . $_SESSION['user_id'] . ' AND is_read = 0) AS unread,
    (SELECT created_at FROM messages WHERE (sender_id = u.id OR receiver_id = u.id) ORDER BY created_at DESC LIMIT 1) AS last_msg
    FROM users u
    JOIN messages m ON (m.sender_id = u.id OR m.receiver_id = u.id)
    WHERE u.role = "client"
    GROUP BY u.id
    ORDER BY last_msg DESC
')->fetchAll();

$active_id = (int)($_GET['client'] ?? ($clients[0]['id'] ?? 0));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Messages – G4CE Admin</title>
  <link rel="stylesheet" href="../css/style.css"/>
  <link rel="stylesheet" href="../css/dashboard.css"/>
</head>
<body class="dash-body">
<aside class="sidebar">
  <a href="../index.php" class="sidebar-logo"><img src="../images/logo.png" alt="G4CE"/><small>Admin Panel</small></a>
  <nav class="sidebar-nav">
    <a href="dashboard.php" class="sidebar-link">Dashboard</a>
    <a href="bookings.php" class="sidebar-link">Bookings</a>
    <a href="applications.php" class="sidebar-link">Applications</a>
    <a href="clients.php" class="sidebar-link">Clients</a>
    <a href="messages.php" class="sidebar-link active">Messages</a>
    
    <!-- Agents Section -->
    <div class="sidebar-section">
      <button class="sidebar-section-toggle" onclick="toggleAgentsSection()">
        <span class="toggle-arrow">▶</span> Agents
      </button>
      <div class="agents-tabs" id="agentsSection" style="display: none;">
        <a href="applications.php?tab=pending" class="agents-tab">Pending</a>
        <a href="applications.php?tab=archive" class="agents-tab">Archived</a>
      </div>
    </div>
    
    <a href="../process/logout.php" class="sidebar-link sidebar-logout">Logout</a>
  </nav>
  
  <style>
    .sidebar-section {
      margin: 8px 0;
    }
    
    .sidebar-section-toggle {
      width: 100%;
      padding: 12px 16px;
      background: transparent;
      border: none;
      cursor: pointer;
      color: #666;
      font-weight: 600;
      font-size: 14px;
      text-align: left;
      display: flex;
      align-items: center;
      gap: 10px;
      transition: all 0.3s ease;
    }
    
    .sidebar-section-toggle:hover {
      background: rgba(4, 9, 26, 0.05);
      color: var(--navy);
    }
    
    .toggle-arrow {
      display: inline-block;
      transition: transform 0.3s ease;
      font-size: 12px;
    }
    
    .sidebar-section-toggle.expanded .toggle-arrow {
      transform: rotate(90deg);
    }
    
    .agents-tabs {
      display: flex;
      flex-direction: column;
      gap: 4px;
      padding: 8px 0;
      background: rgba(4, 9, 26, 0.03);
      border-left: 3px solid var(--cyan);
      margin-left: 8px;
    }
    
    .agents-tab {
      padding: 10px 16px;
      color: #666;
      text-decoration: none;
      font-size: 13px;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
    }
    
    .agents-tab:hover {
      color: var(--navy);
      background: rgba(0, 168, 255, 0.1);
      padding-left: 20px;
    }
  </style>
  
  <script>
    function toggleAgentsSection() {
      const section = document.getElementById('agentsSection');
      const toggle = event.target.closest('.sidebar-section-toggle');
      
      if (section.style.display === 'none') {
        section.style.display = 'flex';
        toggle.classList.add('expanded');
      } else {
        section.style.display = 'none';
        toggle.classList.remove('expanded');
      }
    }
  </script>
</aside>

<main class="dash-main" style="padding:0;">
  <div class="admin-chat-layout">

    <!-- Sidebar: client list -->
    <div class="admin-chat-sidebar">
      <div class="admin-chat-sidebar-header">Messages</div>
      <?php if (empty($clients)): ?>
        <div class="admin-chat-empty">No messages yet.</div>
      <?php else: foreach ($clients as $c): ?>
        <a href="messages.php?client=<?= $c['id'] ?>"
           class="admin-chat-client <?= $c['id'] == $active_id ? 'active' : '' ?>">
          <div class="dash-avatar" style="width:36px;height:36px;font-size:0.75rem;flex-shrink:0;">
            <?= strtoupper(substr($c['first_name'], 0, 1)) ?>
          </div>
          <div style="flex:1;min-width:0;">
            <div class="admin-chat-client-name"><?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?></div>
            <div class="admin-chat-client-email"><?= htmlspecialchars($c['email']) ?></div>
          </div>
          <?php if ($c['unread'] > 0): ?>
            <span class="fm-badge" style="position:static;border:none;"><?= $c['unread'] ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; endif; ?>
    </div>

    <!-- Chat area -->
    <div class="admin-chat-main">
      <?php if ($active_id): ?>
        <div class="admin-chat-header">
          <?php $client = $db->prepare('SELECT * FROM users WHERE id = ?'); $client->execute([$active_id]); $client = $client->fetch(); ?>
          <div class="dash-avatar" style="width:36px;height:36px;font-size:0.75rem;">
            <?= strtoupper(substr($client['first_name'] ?? 'U', 0, 1)) ?>
          </div>
          <div>
            <div style="font-weight:700;font-size:0.9rem;color:#04091a;"><?= htmlspecialchars(($client['first_name'] ?? '') . ' ' . ($client['last_name'] ?? '')) ?></div>
            <div style="font-size:0.75rem;color:#7090aa;"><?= htmlspecialchars($client['email'] ?? '') ?></div>
          </div>
        </div>
        <div class="fm-messages admin-chat-messages" id="fmMessages" style="max-height:none;flex:1;"></div>
        <form class="fm-input-wrap" onsubmit="sendAdminMsg(event)">
          <input type="text" id="fmInput" placeholder="Type a reply..." autocomplete="off" />
          <button type="submit" class="fm-send-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
          </button>
        </form>
      <?php else: ?>
        <div style="display:flex;align-items:center;justify-content:center;height:100%;color:#7090aa;font-size:0.9rem;">
          Select a conversation to start replying.
        </div>
      <?php endif; ?>
    </div>

  </div>
</main>

<?php if ($active_id): ?>
<script>
const FM_USER_ID  = <?= $_SESSION['user_id'] ?>;
const FM_ADMIN_ID = <?= $active_id ?>;
let fmLastId = 0;

function loadMessages() {
  fetch(`../process/get_messages.php?with=${FM_ADMIN_ID}&last_id=0`)
    .then(r => r.json()).then(msgs => {
      msgs.forEach(m => appendMessage(m));
      if (msgs.length) fmLastId = msgs[msgs.length-1].id;
      scrollToBottom();
    });
}

function pollMessages() {
  fetch(`../process/get_messages.php?with=${FM_ADMIN_ID}&last_id=${fmLastId}`)
    .then(r => r.json()).then(msgs => {
      msgs.forEach(m => appendMessage(m));
      if (msgs.length) { fmLastId = msgs[msgs.length-1].id; scrollToBottom(); }
    });
}

function appendMessage(m) {
  const c = document.getElementById('fmMessages');
  const d = document.createElement('div');
  d.className = 'fm-msg ' + (m.mine ? 'fm-msg-mine' : 'fm-msg-theirs');
  d.innerHTML = `<div class="fm-bubble">${m.message}</div><div class="fm-time">${m.time}</div>`;
  c.appendChild(d);
}

function scrollToBottom() {
  const c = document.getElementById('fmMessages');
  c.scrollTop = c.scrollHeight;
}

function sendAdminMsg(e) {
  e.preventDefault();
  const input = document.getElementById('fmInput');
  const msg   = input.value.trim();
  if (!msg) return;
  input.value = '';
  fetch('../process/send_message.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `message=${encodeURIComponent(msg)}&receiver_id=${FM_ADMIN_ID}`
  }).then(r => r.json()).then(data => {
    if (data.success) {
      appendMessage({ message: data.message, mine: true, time: data.created_at });
      fmLastId = data.id;
      scrollToBottom();
    }
  });
}

loadMessages();
setInterval(pollMessages, 3000);
</script>
<?php endif; ?>
</body>
</html>
