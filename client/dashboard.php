<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'client') {
    header('Location: ../index.php?login_error=1');
    exit;
}
require_once '../config/db.php';
require_once '../config/firebase_helper.php';

$user_id  = $_SESSION['user_id'];

// Get all bookings for this user from Firebase
$fb = getFirebaseDB();
$allBookings = $fb->getAll('bookings');
$bookings = [];

if (is_array($allBookings)) {
    foreach ($allBookings as $booking) {
        if (isset($booking['user_id']) && $booking['user_id'] === $user_id) {
            $bookings[] = $booking;
        }
    }
}

// Sort by created_at descending
usort($bookings, function($a, $b) {
    $dateA = strtotime($a['created_at'] ?? '0');
    $dateB = strtotime($b['created_at'] ?? '0');
    return $dateB - $dateA;
});

$total     = count($bookings);
$pending   = count(array_filter($bookings, fn($b) => $b['status'] === 'pending'));
$confirmed = count(array_filter($bookings, fn($b) => $b['status'] === 'confirmed'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Client Dashboard – G4CE BPO</title>
  <link rel="stylesheet" href="../css/style.css"/>
  <link rel="stylesheet" href="../css/dashboard.css"/>
</head>
<body class="dash-body">

<aside class="sidebar">
  <a href="../index.php" class="sidebar-logo">
    <img src="../images/logo.png" alt="G4CE" />
    <small>BPO Services</small>
  </a>
  <nav class="sidebar-nav">
    <a href="dashboard.php" class="sidebar-link active">Dashboard</a>
    <a href="../booking.php" class="sidebar-link">New Booking</a>
    <a href="../profile.php" class="sidebar-link">My Profile</a>
    <a href="../settings.php" class="sidebar-link">Settings</a>
    <a href="../process/logout.php" class="sidebar-link sidebar-logout">Logout</a>
  </nav>
</aside>

<main class="dash-main">
  <div class="dash-topbar">
    <div>
      <h1 class="dash-title">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?></h1>
      <p class="dash-sub">Here's your G4CE client overview.</p>
    </div>
    <div class="dash-user">
      <div class="dash-avatar"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
      <span><?= htmlspecialchars($_SESSION['user_email']) ?></span>
    </div>
  </div>

  <div class="dash-cards">
    <div class="dash-card">
      <div class="dash-card-label">Total Bookings</div>
      <div class="dash-card-num"><?= $total ?></div>
    </div>
    <div class="dash-card">
      <div class="dash-card-label">Pending</div>
      <div class="dash-card-num"><?= $pending ?></div>
    </div>
    <div class="dash-card">
      <div class="dash-card-label">Confirmed</div>
      <div class="dash-card-num"><?= $confirmed ?></div>
    </div>
  </div>

  <div class="dash-section">
    <h2 class="dash-section-title">My Bookings</h2>
    <?php if (empty($bookings)): ?>
      <div class="dash-empty">
        <p>No bookings yet. <a href="../booking.php">Book a consultation</a> to get started.</p>
      </div>
    <?php else: ?>
      <div class="dash-table-wrap">
        <table class="dash-table">
          <thead>
            <tr><th>Date</th><th>Service</th><th>Preferred Date</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($bookings as $b): ?>
            <tr>
              <td><?= date('M d, Y', strtotime($b['created_at'])) ?></td>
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
</main>
</body>
</html>
