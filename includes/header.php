<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'config/debug.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>G4CE BPO Services</title>
  <link rel="stylesheet" href="css/style.css" />
</head>
<body>

<nav class="navbar">
  <div class="nav-container">

    <a href="index.php" class="logo">
      <img src="images/logo.png" alt="G4CE BPO Services" class="logo-img" />
      <small class="logo-sub">BPO Services</small>
    </a>

    <ul class="nav-links" id="navLinks">
      <li><a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">Home</a></li>
      <li><a href="about.php" class="<?= basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : '' ?>">About</a></li>
      <li><a href="services.php" class="<?= basename($_SERVER['PHP_SELF']) == 'services.php' ? 'active' : '' ?>">Services</a></li>
      <li><a href="careers.php" class="<?= basename($_SERVER['PHP_SELF']) == 'careers.php' ? 'active' : '' ?>">Careers</a></li>
      <li><a href="booking.php" class="nav-cta <?= basename($_SERVER['PHP_SELF']) == 'booking.php' ? 'active' : '' ?>">Book a Consultation</a></li>
    </ul>

    <!-- Notification Bell + User (logged in only) -->
    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="nav-right-group">
      <?php
        require_once 'config/db.php';
        $db    = getDB();
        $stmt  = $db->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
        $stmt->execute([$_SESSION['user_id']]);
        $notifs       = $stmt->fetchAll();
        $unread_count = count(array_filter($notifs, fn($n) => !$n['is_read']));
      ?>
      <!-- Bell -->
      <div class="nav-notif" id="notifDropdown">
        <button class="nav-notif-btn" id="notifBtn">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <?php if ($unread_count > 0): ?>
            <span class="notif-badge"><?= $unread_count > 9 ? '9+' : $unread_count ?></span>
          <?php endif; ?>
        </button>
        <div class="notif-menu" id="notifMenu">
          <div class="notif-menu-header">
            <span>Notifications</span>
            <?php if ($unread_count > 0): ?>
              <a href="process/mark_read.php" class="notif-mark-all">Mark all read</a>
            <?php endif; ?>
          </div>
          <div class="notif-list">
            <?php if (empty($notifs)): ?>
              <div class="notif-empty">No notifications yet.</div>
            <?php else: foreach ($notifs as $n): ?>
              <a href="<?= htmlspecialchars($n['link']) ?>" class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>">
                <div class="notif-dot"></div>
                <div class="notif-content">
                  <div class="notif-title"><?= htmlspecialchars($n['title']) ?></div>
                  <div class="notif-msg"><?= htmlspecialchars($n['message']) ?></div>
                  <div class="notif-time"><?= date('M d, g:i A', strtotime($n['created_at'])) ?></div>
                </div>
              </a>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>

      <!-- User Dropdown -->
      <div class="nav-user-dropdown" id="userDropdown">
        <button class="nav-user-btn" id="userDropdownBtn">
          <div class="nav-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
          <span><?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?></span>
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="nav-dropdown-menu" id="userDropdownMenu">
          <div class="nav-dropdown-header">
            <div class="nav-dropdown-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
            <div>
              <div class="nav-dropdown-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
              <div class="nav-dropdown-email"><?= htmlspecialchars($_SESSION['user_email']) ?></div>
            </div>
          </div>
          <div class="nav-dropdown-divider"></div>
          <a href="profile.php" class="nav-dropdown-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Profile
          </a>
          <a href="settings.php" class="nav-dropdown-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            Settings
          </a>
          <div class="nav-dropdown-divider"></div>
          <a href="process/logout.php" class="nav-dropdown-item nav-dropdown-logout">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Logout
          </a>
        </div>
      </div>
    </div>
    <?php else: ?>
      <button class="nav-login-btn" id="openLoginModal">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Login
      </button>
    <?php endif; ?>

    <button class="hamburger" id="hamburger" aria-label="Toggle menu">
      <span></span>
      <span></span>
      <span></span>
    </button>

  </div>
</nav>

<!-- Login / Register Modal -->
<div class="modal-overlay" id="loginModal">
  <div class="modal">

    <!-- LOGIN PANEL -->
    <div id="panelLogin">
      <div class="modal-top-banner">
        <button class="modal-close" id="closeLoginModal">&times;</button>
        <div class="modal-brand">
          <img src="images/logo.png" alt="G4CE" class="modal-logo" />
          <h3>Welcome Back</h3>
          <p>Login to your G4CE account</p>
        </div>
      </div>
      <div class="modal-body-inner">
        <?php if (isset($_GET['login_error'])): ?>
          <div class="alert alert-error" style="margin-bottom:16px;">Invalid email or password.</div>
        <?php endif; ?>
        <form action="process/login.php" method="POST" class="modal-form">
          <div class="form-group">
            <label>Email Address</label>
            <div class="input-icon-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              <input type="email" name="email" placeholder="you@email.com" required />
            </div>
          </div>
          <div class="form-group">
            <label>Password</label>
            <div class="input-icon-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input type="password" name="password" id="loginPassword" placeholder="••••••••" required />
              <button type="button" class="toggle-pw" onclick="togglePw('loginPassword', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-full modal-submit">Login</button>
        </form>
        <p class="modal-footer-text">Don't have an account? <a href="#" id="showRegister">Register here</a></p>
      </div>
    </div>

    <!-- REGISTER PANEL -->
    <div id="panelRegister" style="display:none;">
      <div class="modal-top-banner">
        <button class="modal-close" id="closeRegisterModal">&times;</button>
        <div class="modal-brand">
          <img src="images/logo.png" alt="G4CE" class="modal-logo" />
          <h3>Create Account</h3>
          <p>Join G4CE as a client today</p>
        </div>
      </div>
      <div class="modal-body-inner">
        <?php if (isset($_GET['reg_error'])): ?>
          <div class="alert alert-error" style="margin-bottom:16px;">
            <?= $_GET['reg_error'] === 'exists' ? 'Email already registered.' : 'Please check your details.' ?>
          </div>
        <?php endif; ?>
        <?php if (isset($_GET['reg_success'])): ?>
          <div class="alert alert-success" style="margin-bottom:16px;">Account created! You can now login.</div>
        <?php endif; ?>
        <form action="process/register.php" method="POST" class="modal-form">
          <div class="form-row">
            <div class="form-group">
              <label>First Name</label>
              <input type="text" name="first_name" placeholder="Juan" required />
            </div>
            <div class="form-group">
              <label>Last Name</label>
              <input type="text" name="last_name" placeholder="dela Cruz" required />
            </div>
          </div>
          <div class="form-group">
            <label>Email Address</label>
            <div class="input-icon-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              <input type="email" name="email" placeholder="juan@email.com" required />
            </div>
          </div>
          <div class="form-group">
            <label>Phone Number</label>
            <div class="input-icon-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.4 2 2 0 0 1 3.6 1.22h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.82a16 16 0 0 0 6.29 6.29l.96-.96a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
              <input type="tel" name="phone" placeholder="+63 912 345 6789" required />
            </div>
          </div>
          <div class="form-group">
            <label>Password</label>
            <div class="input-icon-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input type="password" name="password" id="regPassword" placeholder="Min. 8 characters" required minlength="8" />
              <button type="button" class="toggle-pw" onclick="togglePw('regPassword', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>
          <div class="form-group">
            <label>Confirm Password</label>
            <div class="input-icon-wrap">
              <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input type="password" name="confirm_password" id="regConfirm" placeholder="Repeat password" required minlength="8" />
              <button type="button" class="toggle-pw" onclick="togglePw('regConfirm', this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-full modal-submit">Create Account</button>
        </form>
        <p class="modal-footer-text">Already have an account? <a href="#" id="showLogin">Login here</a></p>
      </div>
    </div>

  </div>
</div>

<script>
  // Hamburger
  const hamburger = document.getElementById('hamburger');
  const navLinks  = document.getElementById('navLinks');
  hamburger.addEventListener('click', () => {
    navLinks.classList.toggle('open');
    hamburger.classList.toggle('active');
  });

  // Modal
  const modal   = document.getElementById('loginModal');
  const openBtn = document.getElementById('openLoginModal');

  function openModal() { if (modal) modal.classList.add('open'); }
  function closeModal() { if (modal) modal.classList.remove('open'); }

  if (openBtn) openBtn.addEventListener('click', openModal);
  if (modal) modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

  const closeBtnLogin    = document.getElementById('closeLoginModal');
  const closeBtnRegister = document.getElementById('closeRegisterModal');
  if (closeBtnLogin)    closeBtnLogin.addEventListener('click', closeModal);
  if (closeBtnRegister) closeBtnRegister.addEventListener('click', closeModal);

  // Panel toggle
  const panelLogin    = document.getElementById('panelLogin');
  const panelRegister = document.getElementById('panelRegister');
  const showReg       = document.getElementById('showRegister');
  const showLog       = document.getElementById('showLogin');

  if (showReg) showReg.addEventListener('click', (e) => {
    e.preventDefault();
    panelLogin.style.display    = 'none';
    panelRegister.style.display = 'block';
  });

  if (showLog) showLog.addEventListener('click', (e) => {
    e.preventDefault();
    panelRegister.style.display = 'none';
    panelLogin.style.display    = 'block';
  });

  // Auto-open on error/success params
  const params = new URLSearchParams(window.location.search);
  if (params.has('login_error')) {
    openModal();
  }
  if (params.has('reg_error') || params.has('reg_success')) {
    openModal();
    panelLogin.style.display    = 'none';
    panelRegister.style.display = 'block';
  }

  // Notification bell
  const notifBtn  = document.getElementById('notifBtn');
  const notifMenu = document.getElementById('notifMenu');
  if (notifBtn) {
    notifBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      notifMenu.classList.toggle('open');
      // close user dropdown if open
      if (userMenu) userMenu.classList.remove('open');
      if (userBtn)  userBtn.classList.remove('active');
    });
    document.addEventListener('click', () => notifMenu.classList.remove('open'));
  }

  // User dropdown
  const userBtn  = document.getElementById('userDropdownBtn');
  const userMenu = document.getElementById('userDropdownMenu');
  if (userBtn) {
    userBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      userMenu.classList.toggle('open');
      userBtn.classList.toggle('active');
    });
    document.addEventListener('click', () => {
      userMenu.classList.remove('open');
      userBtn.classList.remove('active');
    });
  }

  // Clean URL params so refresh won't re-open modal
  if (params.has('login_error') || params.has('reg_error') || params.has('reg_success')) {
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  // Auth-guard booking buttons
  document.querySelectorAll('a[href="booking.php"], a[href="../booking.php"]').forEach(btn => {
    btn.addEventListener('click', function(e) {
      <?php if (!isset($_SESSION['user_id'])): ?>
      e.preventDefault();
      openModal();
      <?php endif; ?>
    });
  });

  // Show/hide password toggle
  function togglePw(id, btn) {
    const input = document.getElementById(id);
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.classList.toggle('active', isHidden);
  }
</script>
