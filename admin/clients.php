<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php'); exit;
}
require_once '../config/db.php';
require_once '../config/firebase_helper.php';

// Search
$search = trim($_GET['search'] ?? '');

// Get all users from Firebase
$allUsers = getFirebaseDB()->getAll('users');
$clients = [];

if (is_array($allUsers)) {
    foreach ($allUsers as $key => $user) {
        // Only include clients
        if (($user['role'] ?? '') !== 'client') {
            continue;
        }
        
        // Add ID to user data
        $user['id'] = $key;
        
        // Search filter
        if ($search) {
            $search_lower = strtolower($search);
            $first = strtolower($user['first_name'] ?? '');
            $last = strtolower($user['last_name'] ?? '');
            $email = strtolower($user['email'] ?? '');
            
            if (strpos($first, $search_lower) === false && 
                strpos($last, $search_lower) === false && 
                strpos($email, $search_lower) === false) {
                continue;
            }
        }
        
        // Count bookings for this user
        $allBookings = getFirebaseDB()->getAll('bookings');
        $total_bookings = 0;
        if (is_array($allBookings)) {
            foreach ($allBookings as $booking) {
                if (($booking['user_id'] ?? '') === $key) {
                    $total_bookings++;
                }
            }
        }
        $user['total_bookings'] = $total_bookings;
        
        $clients[] = $user;
    }
}

// Sort by created_at descending
usort($clients, function($a, $b) {
    $dateA = strtotime($a['created_at'] ?? '0');
    $dateB = strtotime($b['created_at'] ?? '0');
    return $dateB - $dateA;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Clients – G4CE Admin</title>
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
    <a href="clients.php" class="sidebar-link active">Clients</a>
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
<main class="dash-main">
  <div class="dash-topbar">
    <div>
      <h1 class="dash-title">Clients</h1>
      <p class="dash-sub">All registered client accounts.</p>
    </div>
  </div>

  <!-- Filters -->
  <div class="dash-filters">
    <form method="GET" class="dash-filter-form">
      <input type="text" name="search" placeholder="Search name or email..." value="<?= htmlspecialchars($search) ?>" />
      <button type="submit" class="btn btn-primary" style="padding:10px 20px;">Search</button>
      <?php if ($search): ?>
        <a href="clients.php" class="btn btn-outline" style="padding:10px 20px;color:#666;border-color:#ddd;">Clear</a>
      <?php endif; ?>
    </form>
    <span class="dash-count"><?= count($clients) ?> client<?= count($clients) !== 1 ? 's' : '' ?></span>
  </div>

  <div class="dash-section">
    <?php if (empty($clients)): ?>
      <div class="dash-empty"><p>No clients found.</p></div>
    <?php else: ?>
      <div class="dash-table-wrap">
        <table class="dash-table">
          <thead>
            <tr><th>Registered</th><th>Name</th><th>Email</th><th>Phone</th><th>Bookings</th></tr>
          </thead>
          <tbody>
            <?php foreach ($clients as $c): ?>
            <tr>
              <td><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <div class="dash-avatar" style="width:30px;height:30px;font-size:0.7rem;">
                    <?= strtoupper(substr($c['first_name'], 0, 1)) ?>
                  </div>
                  <?= htmlspecialchars($c['first_name'] . ' ' . $c['last_name']) ?>
                </div>
              </td>
              <td><?= htmlspecialchars($c['email']) ?></td>
              <td><?= htmlspecialchars($c['phone'] ?: '—') ?></td>
              <td>
                <span class="dash-badge <?= $c['total_bookings'] > 0 ? 'confirmed' : 'new' ?>">
                  <?= $c['total_bookings'] ?> booking<?= $c['total_bookings'] !== 1 ? 's' : '' ?>
                </span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</main>
</body>
</html>
