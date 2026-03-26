<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="index.php" class="logo">
          <img src="images/logo.png" alt="G4CE BPO Services" class="logo-img" style="height:34px;" />
          <small class="logo-sub">BPO Services</small>
        </a>
        <p>Your trusted outsourcing partner for business growth and operational excellence.</p>
      </div>
      <div>
        <h4>Navigation</h4>
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="about.php">About</a></li>
          <li><a href="services.php">Services</a></li>
          <li><a href="booking.php">Book a Consultation</a></li>
          <li><a href="careers.php">Careers</a></li>
        </ul>
      </div>
      <div class="footer-contact">
        <h4>Contact</h4>
        <p>info@g4cebpo.com</p>
        <p>+63 912 345 6789</p>
        <p>Makati City, Philippines</p>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <?php echo date('Y'); ?> G4CE BPO Services. All rights reserved.</p>
      <p>Philippines</p>
    </div>
  </div>
</footer>
<?php include 'includes/debugbar.php'; ?>

<?php if (isset($_SESSION['user_id'])): ?>
<?php
  require_once 'config/db.php';
  $db_msg = getDB();
  // Get admin id
  $admin = $db_msg->query('SELECT id, first_name FROM users WHERE role = "admin" LIMIT 1')->fetch();
  // Unread count
  $unread_msgs = 0;
  if ($admin) {
    $stmt = $db_msg->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0');
    $stmt->execute([$admin['id'], $_SESSION['user_id']]);
    $unread_msgs = $stmt->fetchColumn();
  }
?>
<!-- Floating Messenger -->
<div class="fm-wrap" id="fmWrap">

  <!-- Toggle Button -->
  <button class="fm-toggle" id="fmToggle" onclick="toggleMessenger()">
    <svg class="fm-icon-chat" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    <svg class="fm-icon-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="display:none;"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    <?php if ($unread_msgs > 0): ?>
      <span class="fm-badge" id="fmBadge"><?= $unread_msgs ?></span>
    <?php else: ?>
      <span class="fm-badge" id="fmBadge" style="display:none;">0</span>
    <?php endif; ?>
  </button>

  <!-- Chat Box -->
  <div class="fm-box" id="fmBox">
    <div class="fm-header">
      <div class="fm-header-info">
        <div class="fm-header-avatar">G4</div>
        <div>
          <div class="fm-header-name">G4CE Support</div>
          <div class="fm-header-status"><span class="fm-online-dot"></span> Online</div>
        </div>
      </div>
      <button class="fm-header-close" onclick="toggleMessenger()">&times;</button>
    </div>

    <div class="fm-messages" id="fmMessages">
      <div class="fm-welcome">
        <div class="fm-welcome-avatar">G4</div>
        <p>Hi <?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?>! How can we help you today?</p>
      </div>
    </div>

    <form class="fm-input-wrap" id="fmForm" onsubmit="sendMessage(event)">
      <input type="text" id="fmInput" placeholder="Type a message..." autocomplete="off" />
      <button type="submit" class="fm-send-btn">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
      </button>
    </form>
  </div>
</div>

<script>
const FM_USER_ID   = <?= json_encode((string)($_SESSION['user_id'] ?? '')) ?>;
const FM_ADMIN_ID  = <?= json_encode((string)($admin['id'] ?? '')) ?>;
let fmOpen         = false;
let fmLastId       = 0;
let fmPollInterval = null;

function toggleMessenger() {
  fmOpen = !fmOpen;
  const box    = document.getElementById('fmBox');
  const toggle = document.getElementById('fmToggle');
  const iconChat  = toggle.querySelector('.fm-icon-chat');
  const iconClose = toggle.querySelector('.fm-icon-close');

  box.classList.toggle('open', fmOpen);
  iconChat.style.display  = fmOpen ? 'none'  : 'block';
  iconClose.style.display = fmOpen ? 'block' : 'none';

  if (fmOpen) {
    loadMessages();
    fmPollInterval = setInterval(pollMessages, 3000);
    document.getElementById('fmBadge').style.display = 'none';
  } else {
    clearInterval(fmPollInterval);
  }
}

function loadMessages() {
  fetch(`process/get_messages.php?with=${FM_ADMIN_ID}&last_id=0`)
    .then(r => r.json())
    .then(msgs => {
      const container = document.getElementById('fmMessages');
      msgs.forEach(m => appendMessage(m, false));
      if (msgs.length) fmLastId = msgs[msgs.length - 1].id;
      scrollToBottom();
    });
}

function pollMessages() {
  fetch(`process/get_messages.php?with=${FM_ADMIN_ID}&last_id=${fmLastId}`)
    .then(r => r.json())
    .then(msgs => {
      msgs.forEach(m => appendMessage(m, true));
      if (msgs.length) fmLastId = msgs[msgs.length - 1].id;
    });
}

function appendMessage(m, scroll) {
  const container = document.getElementById('fmMessages');
  const div = document.createElement('div');
  div.className = 'fm-msg ' + (m.mine ? 'fm-msg-mine' : 'fm-msg-theirs');
  div.innerHTML = `<div class="fm-bubble">${m.message}</div><div class="fm-time">${m.time}</div>`;
  container.appendChild(div);
  if (scroll) scrollToBottom();
}

function scrollToBottom() {
  const c = document.getElementById('fmMessages');
  c.scrollTop = c.scrollHeight;
}

function sendMessage(e) {
  e.preventDefault();
  const input = document.getElementById('fmInput');
  const msg   = input.value.trim();
  if (!msg) return;
  input.value = '';

  fetch('process/send_message.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `message=${encodeURIComponent(msg)}&receiver_id=${FM_ADMIN_ID}`
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      appendMessage({ message: data.message, mine: true, time: data.created_at }, true);
      fmLastId = data.id;
    }
  });
}
</script>
<?php endif; ?>

</body>
</html>
