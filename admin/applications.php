<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php'); exit;
}
require_once '../config/db.php';
require_once '../config/firebase_helper.php';
require_once '../config/email.php';

// Handle status update with interview scheduling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['app_id'], $_POST['status'])) {
    $app_id = $_POST['app_id'];
    $new_status = $_POST['status'];
    
    // Get applicant details from Firebase
    $app = getFirebaseDB()->get('applications', $app_id);
    
    // Get applicant user info
    if ($app && isset($app['user_id'])) {
        $user = FirebaseHelper::getUser($app['user_id']);
        if ($user) {
            $app['email'] = $user['email'];
            $app['first_name'] = $user['first_name'];
        }
    }
    
    if ($app) {
        // If approving, check for interview date
        if ($new_status === 'approved' && isset($_POST['interview_date'], $_POST['interview_time'])) {
            $interview_datetime = $_POST['interview_date'] . ' ' . $_POST['interview_time'];
            getFirebaseDB()->update('applications', $app_id, [
                'status' => $new_status,
                'interview_date' => $interview_datetime
            ]);
            
            // Send email notification to applicant
            $to = $app['email'];
            $subject = "Interview Scheduled - G4CE BPO Services";
            $firstName = htmlspecialchars($app['first_name']);
            $position = htmlspecialchars($app['position']);
            $interviewDate = date('F d, Y', strtotime($_POST['interview_date']));
            $interviewTime = $_POST['interview_time'];
            
            $message = "Dear {$firstName},\n\n";
            $message .= "Congratulations! We're pleased to inform you that you have been approved for the position of {$position}.\n\n";
            $message .= "Interview Details:\n";
            $message .= "Date: {$interviewDate}\n";
            $message .= "Time: {$interviewTime}\n\n";
            $message .= "Please confirm your attendance by replying to this email.\n\n";
            $message .= "Best regards,\nG4CE BPO Services Team";
            
            sendEmail($to, $subject, $message, 'admin@g4cebpo.com');
            
            header('Location: applications.php?updated=1&scheduled=1'); exit;
        } else {
            // Just update status without interview date
            getFirebaseDB()->update('applications', $app_id, ['status' => $new_status]);
            header('Location: applications.php?updated=1'); exit;
        }
    }
}

// Filters
$tab            = $_GET['tab'] ?? 'pending';  // pending | archive
$search         = trim($_GET['search'] ?? '');

// Get all applications from Firebase
$allApps = getFirebaseDB()->getAll('applications');
$apps = [];

if (is_array($allApps)) {
    foreach ($allApps as $key => $app) {
        // Add ID to app data
        $app['id'] = $key;
        
        // Get user info if linked
        if (isset($app['user_id'])) {
            $user = FirebaseHelper::getUser($app['user_id']);
            if ($user) {
                $app['email'] = $user['email'];
                $app['first_name'] = $user['first_name'] ?? '';
                $app['last_name'] = $user['last_name'] ?? '';
            }
        }
        
        // Filter by tab
        if ($tab === 'pending' && $app['status'] !== 'pending') {
            continue;
        } elseif ($tab === 'archive' && !in_array($app['status'], ['approved', 'rejected'])) {
            continue;
        }
        
        // Search filter
        if ($search) {
            $search_lower = strtolower($search);
            $first = strtolower($app['first_name'] ?? '');
            $last = strtolower($app['last_name'] ?? '');
            $email = strtolower($app['email'] ?? '');
            $position = strtolower($app['position'] ?? '');
            
            if (strpos($first, $search_lower) === false && 
                strpos($last, $search_lower) === false && 
                strpos($email, $search_lower) === false && 
                strpos($position, $search_lower) === false) {
                continue;
            }
        }
        
        $apps[] = $app;
    }
}

// Sort by created_at descending
usort($apps, function($a, $b) {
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
  <title>Applications – G4CE Admin</title>
  <link rel="stylesheet" href="../css/style.css"/>
  <link rel="stylesheet" href="../css/dashboard.css"/>
</head>
<body class="dash-body">
<aside class="sidebar">
  <a href="../index.php" class="sidebar-logo"><img src="../images/logo.png" alt="G4CE"/><small>Admin Panel</small></a>
  <nav class="sidebar-nav">
    <a href="dashboard.php" class="sidebar-link">Dashboard</a>
    <a href="bookings.php" class="sidebar-link">Bookings</a>
    <a href="applications.php" class="sidebar-link active">Applications</a>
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
      <h1 class="dash-title">Applications</h1>
      <p class="dash-sub">Review and manage job applications.</p>
    </div>
  </div>

  <?php if (isset($_GET['updated'])): ?>
    <div class="alert alert-success" style="margin-bottom:20px;">
      <?php
        if (isset($_GET['scheduled'])) {
          echo 'Interview scheduled! ✅ Email sent to applicant with interview details.';
        } else {
          echo 'Application status updated.';
        }
      ?>
    </div>
  <?php endif; ?>

  <!-- Tab Navigation -->
  <div class="tab-navigation">
    <a href="?tab=pending" class="tab-link <?= $tab === 'pending' ? 'active' : '' ?>">
      Active Applications
    </a>
    <a href="?tab=archive" class="tab-link <?= $tab === 'archive' ? 'active' : '' ?>">
      Archive (Approved/Rejected)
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
      <input type="text" name="search" placeholder="Search name, email, position..." value="<?= htmlspecialchars($search) ?>" />
      <button type="submit" class="btn btn-primary" style="padding:10px 20px;">Search</button>
      <?php if ($search): ?>
        <a href="?tab=<?= htmlspecialchars($tab) ?>" class="btn btn-outline" style="padding:10px 20px;color:#666;border-color:#ddd;">Clear</a>
      <?php endif; ?>
    </form>
    <span class="dash-count"><?= count($apps) ?> record<?= count($apps) !== 1 ? 's' : '' ?></span>
  </div>

  <div class="dash-section">
    <?php if (empty($apps)): ?>
      <div class="dash-empty"><p>No applications found.</p></div>
    <?php else: ?>
      <div class="dash-table-wrap">
        <table class="dash-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Position</th>
              <th>Experience</th>
              <th>Resume</th>
              <th>Status</th>
              <?php if ($tab === 'archive'): ?>
                <th>Interview Date</th>
              <?php else: ?>
                <th>Action</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($apps as $a): ?>
            <tr>
              <td><?= date('M d, Y', strtotime($a['created_at'])) ?></td>
              <td><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></td>
              <td><?= htmlspecialchars($a['email']) ?></td>
              <td><?= htmlspecialchars($a['phone']) ?></td>
              <td><?= htmlspecialchars($a['position']) ?></td>
              <td><?= htmlspecialchars($a['experience']) ?></td>
              <td>
                <?php if ($a['resume_path']): ?>
                  <a href="../<?= htmlspecialchars($a['resume_path']) ?>" target="_blank" class="dash-link">View</a>
                <?php else: ?>
                  <span style="color:#aaa;">—</span>
                <?php endif; ?>
              </td>
              <td><span class="dash-badge <?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
              
              <?php if ($tab === 'archive'): ?>
                <td>
                  <?php if ($a['interview_date']): ?>
                    <?= date('M d, Y @ g:i A', strtotime($a['interview_date'])) ?>
                  <?php elseif ($a['status'] === 'approved'): ?>
                    <span style="color:#f97316;">Pending Schedule</span>
                  <?php else: ?>
                    <span style="color:#aaa;">—</span>
                  <?php endif; ?>
                </td>
              <?php else: ?>
                <td>
                  <form method="POST" class="dash-action-form" onsubmit="handleStatusChange(event, this)">
                    <input type="hidden" name="app_id" value="<?= $a['id'] ?>" />
                    <input type="hidden" name="applicant_name" value="<?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?>" />
                    <input type="hidden" name="applicant_email" value="<?= htmlspecialchars($a['email']) ?>" />
                    <input type="hidden" name="applicant_position" value="<?= htmlspecialchars($a['position']) ?>" />
                    <select name="status" class="dash-inline-select">
                      <option value="pending"  <?= $a['status']==='pending'  ? 'selected':'' ?>>Pending</option>
                      <option value="approved" <?= $a['status']==='approved' ? 'selected':'' ?>>Approved</option>
                      <option value="rejected" <?= $a['status']==='rejected' ? 'selected':'' ?>>Rejected</option>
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

<!-- Interview Scheduling Modal -->
<div class="modal-overlay" id="interviewModal" style="display:none;">
  <div class="modal" style="max-width:450px;">
    <div class="modal-top-banner">
      <button class="modal-close" onclick="closeInterviewModal()">&times;</button>
      <div class="modal-brand">
        <h3>Schedule Interview</h3>
        <p id="modalApplicantName"></p>
      </div>
    </div>
    <div class="modal-body-inner">
      <form id="interviewForm" method="POST">
        <input type="hidden" id="hiddenAppId" name="app_id" />
        <input type="hidden" id="hiddenStatus" name="status" value="approved" />
        
        <div class="form-group">
          <label>Interview Date *</label>
          <input type="date" id="interviewDate" name="interview_date" required />
        </div>
        
        <div class="form-group">
          <label>Interview Time *</label>
          <select id="interviewTime" name="interview_time" required>
            <option value="">-- Select Time --</option>
            <option value="9:00 AM">9:00 AM</option>
            <option value="10:00 AM">10:00 AM</option>
            <option value="11:00 AM">11:00 AM</option>
            <option value="1:00 PM">1:00 PM</option>
            <option value="2:00 PM">2:00 PM</option>
            <option value="3:00 PM">3:00 PM</option>
            <option value="4:00 PM">4:00 PM</option>
          </select>
        </div>
        
        <button type="submit" class="btn btn-primary btn-full modal-submit">Schedule Interview</button>
      </form>
    </div>
  </div>
</div>

<style>
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex !important; align-items: center; justify-content: center; z-index: 9999; }
.modal { background: white; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); overflow: hidden; }
.modal-top-banner { background: var(--navy); color: white; padding: 20px; position: relative; }
.modal-close { position: absolute; top: 10px; right: 15px; background: none; border: none; font-size: 28px; color: white; cursor: pointer; }
.modal-brand h3 { font-size: 1.2rem; margin-bottom: 5px; }
.modal-brand p { font-size: 0.9rem; opacity: 0.8; }
.modal-body-inner { padding: 24px; }
.form-group { margin-bottom: 18px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: var(--navy); }
.form-group input, .form-group select { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 14px; }
.form-group input:focus, .form-group select:focus { outline: none; border-color: var(--cyan); box-shadow: 0 0 0 3px rgba(0,168,255,0.1); }
.modal-submit { margin-top: 10px; }
</style>

<script>
let currentForm = null;

function handleStatusChange(e, form) {
  e.preventDefault();
  const status = form.querySelector('select[name="status"]').value;
  
  if (status === 'approved') {
    currentForm = form;
    const applicantName = form.querySelector('input[name="applicant_name"]').value;
    const appId = form.querySelector('input[name="app_id"]').value;
    
    // Set modal content
    document.getElementById('modalApplicantName').textContent = applicantName;
    document.getElementById('hiddenAppId').value = appId;
    
    // Set minimum date to today
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('interviewDate').setAttribute('min', today);
    document.getElementById('interviewDate').value = '';
    document.getElementById('interviewTime').value = '';
    
    // Show modal
    const modal = document.getElementById('interviewModal');
    modal.style.display = 'flex';
    modal.classList.add('open');
    
    console.log('Modal opened for approval');
  } else {
    form.submit();
  }
}

function closeInterviewModal() {
  const modal = document.getElementById('interviewModal');
  modal.style.display = 'none';
  modal.classList.remove('open');
  currentForm = null;
}

function submitInterview(e) {
  e.preventDefault();
  
  if (!currentForm) {
    alert('Error: No form context');
    return;
  }
  
  const interviewDate = document.getElementById('interviewDate').value;
  const interviewTime = document.getElementById('interviewTime').value;
  
  if (!interviewDate || !interviewTime) {
    alert('Please select both date and time');
    return;
  }
  
  // Create hidden inputs and add to the action form
  const dateInput = document.createElement('input');
  dateInput.type = 'hidden';
  dateInput.name = 'interview_date';
  dateInput.value = interviewDate;
  
  const timeInput = document.createElement('input');
  timeInput.type = 'hidden';
  timeInput.name = 'interview_time';
  timeInput.value = interviewTime;
  
  currentForm.appendChild(dateInput);
  currentForm.appendChild(timeInput);
  
  // Submit the original form
  currentForm.submit();
}

// Attach event listeners
document.addEventListener('DOMContentLoaded', function() {
  const interviewForm = document.getElementById('interviewForm');
  if (interviewForm) {
    interviewForm.addEventListener('submit', submitInterview);
  }
  
  const modal = document.getElementById('interviewModal');
  if (modal) {
    modal.addEventListener('click', function(e) {
      if (e.target === this || e.target.classList.contains('modal-overlay')) {
        closeInterviewModal();
      }
    });
  }
});
</script>
</body>
</html>
