<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?login=1');
    exit;
}

require_once 'config/db.php';
require_once 'config/firebase_helper.php';

// Get user data from Firebase
$user = FirebaseHelper::getUser($_SESSION['user_id']);
if (!$user) {
    header('Location: index.php?login=1');
    exit;
}

$message = '';
$error = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Verify current password
    if (!password_verify($current_password, $user['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        $hashed = password_hash($new_password, PASSWORD_BCRYPT);
        try {
            $fb = getFirebaseDB();
            $fb->update('users', $_SESSION['user_id'], ['password' => $hashed]);
            $message = 'Password changed successfully!';
        } catch (Exception $e) {
            $error = 'Error changing password.';
        }
    }
}

// Handle account deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    $confirm_delete = $_POST['confirm_delete'] ?? '';
    
    if ($confirm_delete === 'DELETE') {
        try {
            $fb = getFirebaseDB();
            $fb->delete('users', $_SESSION['user_id']);
            session_destroy();
            header('Location: index.php?account_deleted=1');
            exit;
        } catch (Exception $e) {
            $error = 'Error deleting account.';
        }
    } else {
        $error = 'Type "DELETE" to confirm account deletion.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Settings – G4CE BPO</title>
    <link rel="stylesheet" href="css/style.css"/>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    
    <main style="padding: 60px 20px;">
        <div style="max-width: 600px; margin: 0 auto;">
            <!-- Change Password -->
            <div style="background: white; border-radius: 12px; padding: 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 20px;">
                <h1 style="color: var(--navy); margin-bottom: 10px; font-size: 28px;">Settings</h1>
                <p style="color: #666; margin-bottom: 30px;">Manage your account security and preferences</p>
                
                <?php if ($message): ?>
                    <div style="background: #d4edda; color: #155724; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid #28a745;">
                        ✓ <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div style="background: #f8d7da; color: #721c24; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid #f5c6cb;">
                        ✗ <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <!-- Change Password Section -->
                <h2 style="color: var(--navy); font-size: 18px; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 2px solid var(--border);">Change Password</h2>
                
                <form method="POST" style="display: flex; flex-direction: column; gap: 16px; margin-bottom: 30px;">
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--navy);">Current Password</label>
                        <input type="password" name="current_password" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 14px;" />
                    </div>
                    
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--navy);">New Password</label>
                        <input type="password" name="new_password" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 14px;" />
                        <small style="color: #999; display: block; margin-top: 4px;">Minimum 6 characters</small>
                    </div>
                    
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--navy);">Confirm New Password</label>
                        <input type="password" name="confirm_password" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 14px;" />
                    </div>
                    
                    <input type="hidden" name="change_password" value="1" />
                    <button type="submit" style="padding: 12px 24px; background: var(--cyan); color: var(--navy); border: none; border-radius: 6px; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s ease; margin-top: 10px;">
                        Change Password
                    </button>
                </form>
                
                <!-- Delete Account Section -->
                <h2 style="color: #d32f2f; font-size: 18px; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 2px solid var(--border);">Danger Zone</h2>
                
                <div style="background: #fff3cd; border-left: 4px solid #ff9800; padding: 16px; border-radius: 6px; margin-bottom: 20px;">
                    <p style="color: #856404; font-weight: 600; margin: 0;">⚠️ Account Deletion</p>
                    <p style="color: #856404; margin: 8px 0 0 0; font-size: 14px;">Deleting your account is permanent and cannot be undone. All your data will be lost.</p>
                </div>
                
                <form method="POST" style="display: flex; flex-direction: column; gap: 16px;">
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: #d32f2f;">Type "DELETE" to confirm</label>
                        <input type="text" name="confirm_delete" placeholder="Type DELETE..." style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 14px;" />
                    </div>
                    
                    <input type="hidden" name="delete_account" value="1" />
                    <button type="submit" onclick="return confirm('Are you absolutely sure? This cannot be undone!');" style="padding: 12px 24px; background: #d32f2f; color: white; border: none; border-radius: 6px; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s ease;">
                        Delete My Account Permanently
                    </button>
                </form>
            </div>
            
            <!-- Quick Links -->
            <div style="background: #f8f9fa; border-radius: 12px; padding: 20px; text-align: center;">
                <p style="color: #666; margin: 0;">
                    <a href="profile.php" style="color: var(--cyan); text-decoration: none; font-weight: 600;">← Back to Profile</a>
                </p>
            </div>
        </div>
    </main>
    
    <?php require_once 'includes/footer.php'; ?>
</body>
</html>
