<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php'); exit;
}
require_once '../config/db.php';
require_once '../config/firebase_helper.php';
require_once '../config/email.php';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'], $_POST['status'])) {
    $booking_id = $_POST['booking_id'];
    $new_status = $_POST['status'];
    
    // Get booking details from Firebase
    $booking = getFirebaseDB()->get('bookings', $booking_id);
    
    if ($booking) {
        // Update status
        getFirebaseDB()->update('bookings', $booking_id, ['status' => $new_status]);
        
        // If approved and client exists, send automatic message and email
        if ($new_status === 'confirmed') {
            require_once '../config/notify.php';
            
            $admin_id = $_SESSION['user_id'];
            $message = "Great news! Your consultation for {$booking['service']} on {$booking['preferred_date']} at {$booking['preferred_time']} has been confirmed. Our team will contact you shortly!";
            
            // Send email to client
            $to = $booking['email'];
            $subject = "Booking Confirmed - G4CE BPO Services";
            $fullName = htmlspecialchars($booking['full_name']);
            $service = htmlspecialchars($booking['service']);
            $date = htmlspecialchars($booking['preferred_date']);
            $time = htmlspecialchars($booking['preferred_time']);
            $company = htmlspecialchars($booking['company']);
            
            $emailMessage = "Dear {$fullName},\n\n";
            $emailMessage .= "Your consultation booking has been confirmed!\n\n";
            $emailMessage .= "Booking Details:\n";
            $emailMessage .= "Service: {$service}\n";
            $emailMessage .= "Date: {$date}\n";
            $emailMessage .= "Time: {$time}\n";
            $emailMessage .= "Company: {$company}\n\n";
            $emailMessage .= "Our team will contact you shortly to finalize the details.\n\n";
            $emailMessage .= "Best regards,\nG4CE BPO Services Team";
            
            sendEmail($to, $subject, $emailMessage, 'admin@g4cebpo.com', 'G4CE BPO Services');
            
            // If registered client, also send message and notification
            if ($booking['user_id']) {
                // Send message from admin to client
                FirebaseHelper::sendMessage($admin_id, $booking['user_id'], $message);
                
                // Also send notification
                FirebaseHelper::sendNotification($booking['user_id'], 'Booking Confirmed!', 'Your consultation booking has been approved. Check your messages for details.', 'client/dashboard.php');
            }
        }
    }
    
    header('Location: bookings.php?updated=1'); exit;
}

// Filters
$tab    = $_GET['tab'] ?? 'pending';  // pending | archive
$search = trim($_GET['search'] ?? '');

// Get all bookings from Firebase
$allBookings = getFirebaseDB()->getAll('bookings');
$bookings = [];

if (is_array($allBookings)) {
    foreach ($allBookings as $key => $booking) {
        if (!is_array($booking)) {
            continue;
        }

        // Add ID to booking data
        $booking['id'] = $key;
        $booking['status'] = $booking['status'] ?? 'pending';
        
        // Filter by tab
        if ($tab === 'pending' && $booking['status'] !== 'pending') {
            continue;
        } elseif ($tab === 'archive' && !in_array($booking['status'], ['confirmed', 'cancelled'])) {
            continue;
        }
        
        // Search filter
        if ($search) {
            $search_lower = strtolower($search);
            $name = strtolower($booking['full_name'] ?? '');
            $email = strtolower($booking['email'] ?? '');
            $company = strtolower($booking['company'] ?? '');
            
            if (strpos($name, $search_lower) === false && 
                strpos($email, $search_lower) === false && 
                strpos($company, $search_lower) === false) {
                continue;
            }
        }
        
        $bookings[] = $booking;
    }
}

// Sort by created_at descending
usort($bookings, function($a, $b) {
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
  <title>Bookings – G4CE Admin</title>
  <link rel="stylesheet" href="../css/style.css"/>
  <link rel="stylesheet" href="../css/dashboard.css"/>
</head>
<body class="dash-body">
<aside class="sidebar">
  <a href="../index.php" class="sidebar-logo"><img src="../images/logo.png" alt="G4CE"/><small>Admin Panel</small></a>
  <nav class="sidebar-nav">
    <a href="dashboard.php" class="sidebar-link">Dashboard</a>
    <a href="bookings.php" class="sidebar-link active">Bookings</a>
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
      <h1 class="dash-title">Bookings</h1>
      <p class="dash-sub">Manage all consultation booking requests.</p>
    </div>
  </div>

  <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success" style="margin-bottom:20px;">Booking status updated.</div>
  <?php endif; ?>

  <!-- Tab Navigation -->
  <div class="tab-navigation">
    <a href="?tab=pending" class="tab-link <?= $tab === 'pending' ? 'active' : '' ?>">
      Pending Bookings
    </a>
    <a href="?tab=archive" class="tab-link <?= $tab === 'archive' ? 'active' : '' ?>">
      Archive (Confirmed/Cancelled)
    </a>
  </div>
  
  <style>
    .tab-navigation {
      display: flex;
      gap: 0;
      margin-bottom: 24px;
      border-bottom: 2px solid var(--border);
      padding-bottom: 0;
      background: #f8f9fa;
      border-radius: 8px 8px 0 0;
      overflow: hidden;
    }
    
    .tab-link {
      flex: 1;
      padding: 14px 20px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: transparent;
      color: #666;
      border: none;
      border-bottom: 3px solid transparent;
      cursor: pointer;
      font-weight: 600;
      font-size: 14px;
      transition: all 0.3s ease;
      text-decoration: none;
      position: relative;
    }
    
    .tab-link:hover {
      background: rgba(4, 9, 26, 0.05);
      color: var(--navy);
    }
    
    .tab-link.active {
      background: white;
      color: var(--navy);
      border-bottom-color: var(--cyan);
      box-shadow: 0 -2px 8px rgba(0,0,0,0.05);
    }
  </style>

  <!-- Filters -->
  <div class="dash-filters">
    <form method="GET" class="dash-filter-form">
      <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>" />
      <input type="text" name="search" placeholder="Search name, email, company..." value="<?= htmlspecialchars($search) ?>" />
      <button type="submit" class="btn btn-primary" style="padding:10px 20px;">Search</button>
      <?php if ($search): ?>
        <a href="?tab=<?= htmlspecialchars($tab) ?>" class="btn btn-outline" style="padding:10px 20px;color:#666;border-color:#ddd;">Clear</a>
      <?php endif; ?>
    </form>
    <span class="dash-count"><?= count($bookings) ?> record<?= count($bookings) !== 1 ? 's' : '' ?></span>
  </div>

  <div class="dash-section">
    <?php if (empty($bookings)): ?>
      <div class="dash-empty"><p>No bookings found.</p></div>
    <?php else: ?>
      <div class="dash-table-wrap">
        <table class="dash-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Name</th>
              <th>Company</th>
              <th>Email</th>
              <th>Service</th>
              <th>Preferred</th>
              <th>Status</th>
              <?php if ($tab === 'pending'): ?>
                <th>Action</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($bookings as $b): ?>
            <tr>
              <td><?= date('M d, Y', strtotime($b['created_at'])) ?></td>
              <td><?= htmlspecialchars($b['full_name']) ?></td>
              <td><?= htmlspecialchars($b['company']) ?></td>
              <td><?= htmlspecialchars($b['email']) ?></td>
              <td><?= htmlspecialchars($b['service']) ?></td>
              <td><?= htmlspecialchars($b['preferred_date']) ?> <?= htmlspecialchars($b['preferred_time']) ?></td>
              <td><span class="dash-badge <?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span></td>
              <?php if ($tab === 'pending'): ?>
                <td>
                  <form method="POST" class="dash-action-form">
                    <input type="hidden" name="booking_id" value="<?= $b['id'] ?>" />
                    <select name="status" class="dash-inline-select">
                      <option value="pending"   <?= $b['status']==='pending'   ? 'selected':'' ?>>Pending</option>
                      <option value="confirmed" <?= $b['status']==='confirmed' ? 'selected':'' ?>>Confirmed</option>
                      <option value="cancelled" <?= $b['status']==='cancelled' ? 'selected':'' ?>>Cancelled</option>
                    </select>
                    <button type="submit" class="dash-action-btn">Save</button>
                  </form>
                </td>
              <?php endif; ?>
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
