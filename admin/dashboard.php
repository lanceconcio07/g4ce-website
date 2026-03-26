<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php?login_error=1');
    exit;
}
require_once '../config/db.php';
$db = getDB();

$total_bookings  = $db->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$total_apps      = $db->query('SELECT COUNT(*) FROM applications')->fetchColumn();
$total_clients   = $db->query('SELECT COUNT(*) FROM users WHERE role = "client"')->fetchColumn();
$pending_books   = $db->query('SELECT COUNT(*) FROM bookings WHERE status = "pending"')->fetchColumn();
$pending_apps    = $db->query('SELECT COUNT(*) FROM applications WHERE status = "pending"')->fetchColumn();

$book_tab = $_GET['book_tab'] ?? 'pending';
$app_tab  = $_GET['app_tab'] ?? 'pending';

// Bookings query
$book_where = $book_tab === 'pending' ? 'WHERE status = "pending"' : '';
$recent_bookings = $db->query("SELECT * FROM bookings $book_where ORDER BY created_at DESC LIMIT 10")->fetchAll();

// Applications query
$app_where = $app_tab === 'pending' ? 'WHERE status = "pending"' : '';
$recent_apps = $db->query("SELECT * FROM applications $app_where ORDER BY created_at DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Dashboard – G4CE BPO</title>
  <link rel="stylesheet" href="../css/style.css"/>
  <link rel="stylesheet" href="../css/dashboard.css"/>
</head>
<body class="dash-body">

<aside class="sidebar">
  <a href="../index.php" class="sidebar-logo">
    <img src="../images/logo.png" alt="G4CE" />
    <small>Admin Panel</small>
  </a>
  <nav class="sidebar-nav">
    <a href="dashboard.php" class="sidebar-link active">Dashboard</a>
    <a href="bookings.php" class="sidebar-link">Bookings</a>
    <a href="applications.php" class="sidebar-link">Applications</a>
    <a href="clients.php" class="sidebar-link">Clients</a>
    <a href="messages.php" class="sidebar-link">Messages</a>
    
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
    
    <!-- Firebase Section -->
    <div class="sidebar-section">
      <a href="migrate_to_firebase.php" class="sidebar-link" style="padding: 12px 16px; color: #f97316; font-weight: 600; background: rgba(249, 115, 22, 0.1); border-left: 3px solid #f97316;">
        Firebase Migration
      </a>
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
</aside>

<main class="dash-main">
  <div class="dash-topbar">
    <div>
      <h1 class="dash-title">Admin Dashboard</h1>
      <p class="dash-sub">G4CE BPO Services management panel.</p>
    </div>
    <div class="dash-user">
      <div class="dash-avatar admin">A</div>
      <span><?= htmlspecialchars($_SESSION['user_email']) ?></span>
    </div>
  </div>

  <div class="dash-cards">
    <div class="dash-card">
      <div class="dash-card-label">Total Bookings</div>
      <div class="dash-card-num"><?= $total_bookings ?></div>
    </div>
    <div class="dash-card">
      <div class="dash-card-label">Pending Bookings</div>
      <div class="dash-card-num"><?= $pending_books ?></div>
    </div>
    <div class="dash-card">
      <div class="dash-card-label">Total Applications</div>
      <div class="dash-card-num"><?= $total_apps ?></div>
    </div>
    <div class="dash-card">
      <div class="dash-card-label">Pending Applications</div>
      <div class="dash-card-num"><?= $pending_apps ?></div>
    </div>
    <div class="dash-card">
      <div class="dash-card-label">Registered Clients</div>
      <div class="dash-card-num"><?= $total_clients ?></div>
    </div>
  </div>

  <!-- Recent Bookings -->
  <div class="dash-section">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h2 class="dash-section-title" style="margin: 0;">Recent Bookings</h2>
      <div class="mini-tabs">
        <a href="?book_tab=pending" class="mini-tab <?= $book_tab === 'pending' ? 'active' : '' ?>">Pending</a>
        <a href="?book_tab=all" class="mini-tab <?= $book_tab === 'all' ? 'active' : '' ?>">All</a>
      </div>
    </div>
    <?php if (empty($recent_bookings)): ?>
      <div class="dash-empty"><p>No bookings.</p></div>
    <?php else: ?>
      <div class="dash-table-wrap">
        <table class="dash-table">
          <thead>
            <tr>
              <th>Date</th><th>Name</th><th>Company</th>
              <th>Email</th><th>Service</th><th>Preferred Date</th><th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent_bookings as $b): ?>
            <tr>
              <td><?= date('M d, Y', strtotime($b['created_at'])) ?></td>
              <td><?= htmlspecialchars($b['full_name']) ?></td>
              <td><?= htmlspecialchars($b['company']) ?></td>
              <td><?= htmlspecialchars($b['email']) ?></td>
              <td><?= htmlspecialchars($b['service']) ?></td>
              <td><?= htmlspecialchars($b['preferred_date']) ?> <?= htmlspecialchars($b['preferred_time']) ?></td>
              <td><span class="dash-badge <?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <!-- Recent Applications -->
  <div class="dash-section">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
      <h2 class="dash-section-title" style="margin: 0;">Recent Applications</h2>
      <div class="mini-tabs">
        <a href="?app_tab=pending" class="mini-tab <?= $app_tab === 'pending' ? 'active' : '' ?>">Pending</a>
        <a href="?app_tab=all" class="mini-tab <?= $app_tab === 'all' ? 'active' : '' ?>">All</a>
      </div>
    </div>
    <?php if (empty($recent_apps)): ?>
      <div class="dash-empty"><p>No applications.</p></div>
    <?php else: ?>
      <div class="dash-table-wrap">
        <table class="dash-table">
          <thead>
            <tr>
              <th>Date</th><th>Name</th><th>Email</th>
              <th>Position</th><th>Experience</th><th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recent_apps as $a): ?>
            <tr>
              <td><?= date('M d, Y', strtotime($a['created_at'])) ?></td>
              <td><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></td>
              <td><?= htmlspecialchars($a['email']) ?></td>
              <td><?= htmlspecialchars($a['position']) ?></td>
              <td><?= htmlspecialchars($a['experience']) ?></td>
              <td><span class="dash-badge <?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <style>
    .mini-tabs {
      display: flex;
      gap: 8px;
    }

    .mini-tab {
      padding: 8px 16px;
      background: #f0f0f0;
      color: #666;
      border: none;
      border-radius: 6px;
      cursor: pointer;
      font-size: 13px;
      font-weight: 600;
      transition: all 0.3s ease;
      text-decoration: none;
    }

    .mini-tab:hover {
      background: rgba(4, 9, 26, 0.1);
      color: var(--navy);
    }

    .mini-tab.active {
      background: var(--navy);
      color: white;
      box-shadow: 0 2px 8px rgba(4, 9, 26, 0.2);
    }
  </style>

</main>
</body>
</html>
