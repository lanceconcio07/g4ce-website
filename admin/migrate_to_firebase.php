<?php
// Firebase Migration Script - Run this to migrate your data from MySQL to Firebase
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require_once '../config/db.php';
require_once '../config/firebase.php';
require_once '../config/firebase_helper.php';

$message = '';
$error = '';

// Check if migration is requested
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'migrate_users') {
            $oldDB = new PDO('mysql:host=localhost;dbname=g4ce_bpo', 'root', '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            $users = $oldDB->query('SELECT * FROM users')->fetchAll();
            $fb = getFirebaseDB();
            
            $count = 0;
            foreach ($users as $user) {
                $fb->set('users', $user['id'], [
                    'id' => $user['id'],
                    'email' => $user['email'],
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'phone' => $user['phone'] ?? '',
                    'company' => $user['company'] ?? '',
                    'role' => $user['role'],
                    'password' => $user['password'],
                    'created_at' => $user['created_at']
                ]);
                $count++;
            }
            
            $message = "✓ Migrated {$count} users to Firebase";
            
        } elseif ($action === 'migrate_bookings') {
            $oldDB = new PDO('mysql:host=localhost;dbname=g4ce_bpo', 'root', '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            $bookings = $oldDB->query('SELECT * FROM bookings')->fetchAll();
            $fb = getFirebaseDB();
            
            $count = 0;
            foreach ($bookings as $booking) {
                $fb->set('bookings', $booking['id'], [
                    'id' => $booking['id'],
                    'user_id' => $booking['user_id'],
                    'email' => $booking['email'],
                    'full_name' => $booking['full_name'],
                    'company' => $booking['company'],
                    'phone' => $booking['phone'],
                    'service' => $booking['service'],
                    'preferred_date' => $booking['preferred_date'],
                    'preferred_time' => $booking['preferred_time'],
                    'status' => $booking['status'],
                    'created_at' => $booking['created_at']
                ]);
                $count++;
            }
            
            $message = "✓ Migrated {$count} bookings to Firebase";
            
        } elseif ($action === 'migrate_applications') {
            $oldDB = new PDO('mysql:host=localhost;dbname=g4ce_bpo', 'root', '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            $apps = $oldDB->query('SELECT * FROM applications')->fetchAll();
            $fb = getFirebaseDB();
            
            $count = 0;
            foreach ($apps as $app) {
                $fb->set('applications', $app['id'], [
                    'id' => $app['id'],
                    'first_name' => $app['first_name'],
                    'last_name' => $app['last_name'],
                    'email' => $app['email'],
                    'phone' => $app['phone'],
                    'position' => $app['position'],
                    'experience' => $app['experience'],
                    'resume_path' => $app['resume_path'],
                    'status' => $app['status'],
                    'interview_date' => $app['interview_date'] ?? null,
                    'created_at' => $app['created_at']
                ]);
                $count++;
            }
            
            $message = "✓ Migrated {$count} applications to Firebase";
            
        } elseif ($action === 'migrate_messages') {
            $oldDB = new PDO('mysql:host=localhost;dbname=g4ce_bpo', 'root', '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            $messages = $oldDB->query('SELECT * FROM messages')->fetchAll();
            $fb = getFirebaseDB();
            
            $count = 0;
            foreach ($messages as $msg) {
                $fb->set('messages', $msg['id'], [
                    'id' => $msg['id'],
                    'sender_id' => $msg['sender_id'],
                    'receiver_id' => $msg['receiver_id'],
                    'message' => $msg['message'],
                    'is_read' => $msg['is_read'],
                    'created_at' => $msg['created_at']
                ]);
                $count++;
            }
            
            $message = "✓ Migrated {$count} messages to Firebase";
            
        } elseif ($action === 'migrate_notifications') {
            $oldDB = new PDO('mysql:host=localhost;dbname=g4ce_bpo', 'root', '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            $notifs = $oldDB->query('SELECT * FROM notifications')->fetchAll();
            $fb = getFirebaseDB();
            
            $count = 0;
            foreach ($notifs as $notif) {
                $fb->set('notifications', $notif['id'], [
                    'id' => $notif['id'],
                    'user_id' => $notif['user_id'],
                    'title' => $notif['title'],
                    'message' => $notif['message'],
                    'link' => $notif['link'],
                    'is_read' => $notif['is_read'],
                    'created_at' => $notif['created_at']
                ]);
                $count++;
            }
            
            $message = "✓ Migrated {$count} notifications to Firebase";
        }
        
    } catch (Exception $e) {
        $error = "Migration error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Firebase Migration – G4CE Admin</title>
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
        <a href="messages.php" class="sidebar-link">Messages</a>
        <a href="migrate_to_firebase.php" class="sidebar-link active">Firebase Migration</a>
        <a href="../process/logout.php" class="sidebar-link sidebar-logout">Logout</a>
    </nav>
</aside>

<main class="dash-main">
    <div class="dash-topbar">
        <div>
            <h1 class="dash-title">Firebase Migration</h1>
            <p class="dash-sub">Migrate your data from MySQL to Firebase Realtime Database</p>
        </div>
    </div>

    <?php if ($message): ?>
        <div style="background: #d4edda; color: #155724; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid #28a745;">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid #f5c6cb;">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <div class="dash-section" style="max-width: 800px;">
        <h2 style="color: var(--navy); margin-bottom: 20px; font-size: 20px;">Migration Steps</h2>

        <div style="display: grid; gap: 16px;">

            <!-- Users -->
            <div style="border: 1px solid var(--border); border-radius: 8px; padding: 16px;">
                <h3 style="color: var(--navy); margin: 0 0 12px 0; font-size: 16px;">1. Migrate Users</h3>
                <p style="color: #666; margin: 0 0 16px 0; font-size: 14px;">Copies all user accounts and credentials to Firebase</p>
                <form method="POST">
                    <input type="hidden" name="action" value="migrate_users" />
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Migrate all users? This may take a moment...');">
                        Start Migration
                    </button>
                </form>
            </div>

            <!-- Bookings -->
            <div style="border: 1px solid var(--border); border-radius: 8px; padding: 16px;">
                <h3 style="color: var(--navy); margin: 0 0 12px 0; font-size: 16px;">2. Migrate Bookings</h3>
                <p style="color: #666; margin: 0 0 16px 0; font-size: 14px;">Copies all consultation bookings to Firebase</p>
                <form method="POST">
                    <input type="hidden" name="action" value="migrate_bookings" />
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Migrate all bookings?');">
                        Start Migration
                    </button>
                </form>
            </div>

            <!-- Applications -->
            <div style="border: 1px solid var(--border); border-radius: 8px; padding: 16px;">
                <h3 style="color: var(--navy); margin: 0 0 12px 0; font-size: 16px;">3. Migrate Applications</h3>
                <p style="color: #666; margin: 0 0 16px 0; font-size: 14px;">Copies all job applications to Firebase</p>
                <form method="POST">
                    <input type="hidden" name="action" value="migrate_applications" />
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Migrate all applications?');">
                        Start Migration
                    </button>
                </form>
            </div>

            <!-- Messages -->
            <div style="border: 1px solid var(--border); border-radius: 8px; padding: 16px;">
                <h3 style="color: var(--navy); margin: 0 0 12px 0; font-size: 16px;">4. Migrate Messages</h3>
                <p style="color: #666; margin: 0 0 16px 0; font-size: 14px;">Copies all messages to Firebase</p>
                <form method="POST">
                    <input type="hidden" name="action" value="migrate_messages" />
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Migrate all messages?');">
                        Start Migration
                    </button>
                </form>
            </div>

            <!-- Notifications -->
            <div style="border: 1px solid var(--border); border-radius: 8px; padding: 16px;">
                <h3 style="color: var(--navy); margin: 0 0 12px 0; font-size: 16px;">5. Migrate Notifications</h3>
                <p style="color: #666; margin: 0 0 16px 0; font-size: 14px;">Copies all notifications to Firebase</p>
                <form method="POST">
                    <input type="hidden" name="action" value="migrate_notifications" />
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Migrate all notifications?');">
                        Start Migration
                    </button>
                </form>
            </div>

        </div>

        <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 16px; border-radius: 8px; margin-top: 30px;">
            <p style="color: #856404; font-weight: 600; margin: 0 0 8px 0;">⚠️ Important:</p>
            <ul style="color: #856404; margin: 0; padding-left: 20px; font-size: 14px;">
                <li>Run migrations in order (Users first, then others)</li>
                <li>Do NOT delete your MySQL database until migration is complete and tested</li>
                <li>Make sure Firebase credentials are correctly configured</li>
                <li>Test the application thoroughly after migration</li>
                <li>Keep your MySQL database as backup for 7 days</li>
            </ul>
        </div>
    </div>
</main>

</body>
</html>
