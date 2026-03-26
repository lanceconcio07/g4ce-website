<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?login=1');
    exit;
}

require_once 'config/db.php';
require_once 'config/firebase_helper.php';

// Get user profile from Firebase
$user = FirebaseHelper::getUser($_SESSION['user_id']);
if (!$user) {
    header('Location: index.php?login=1');
    exit;
}

// Handle profile update
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $company = trim($_POST['company'] ?? '');
    
    if ($first_name && $last_name) {
        try {
            $fb = getFirebaseDB();
            $fb->update('users', $_SESSION['user_id'], [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'phone' => $phone,
                'company' => $company
            ]);
            $message = 'Profile updated successfully!';
            $user['first_name'] = $first_name;
            $user['last_name'] = $last_name;
            $user['phone'] = $phone;
            $user['company'] = $company;
        } catch (Exception $e) {
            $message = 'Error updating profile.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>My Profile – G4CE BPO</title>
    <link rel="stylesheet" href="css/style.css"/>
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    
    <main style="padding: 60px 20px;">
        <div style="max-width: 600px; margin: 0 auto;">
            <div style="background: white; border-radius: 12px; padding: 30px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <h1 style="color: var(--navy); margin-bottom: 10px; font-size: 28px;">My Profile</h1>
                <p style="color: #666; margin-bottom: 30px;">Manage your account information</p>
                
                <?php if ($message): ?>
                    <div style="background: #d4edda; color: #155724; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid #28a745;">
                        ✓ <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" style="display: flex; flex-direction: column; gap: 16px;">
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--navy);">First Name</label>
                        <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 14px;" />
                    </div>
                    
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--navy);">Last Name</label>
                        <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" required style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 14px;" />
                    </div>
                    
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--navy);">Email</label>
                        <input type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" disabled style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 14px; background: #f8f9fa; color: #999;" />
                        <small style="color: #999; display: block; margin-top: 4px;">Email cannot be changed</small>
                    </div>
                    
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--navy);">Phone</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 14px;" />
                    </div>
                    
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--navy);">Company</label>
                        <input type="text" name="company" value="<?= htmlspecialchars($user['company'] ?? '') ?>" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 6px; font-family: inherit; font-size: 14px;" />
                    </div>
                    
                    <div>
                        <label style="display: block; font-weight: 600; margin-bottom: 8px; color: var(--navy);">Member Since</label>
                        <p style="padding: 10px 12px; background: #f8f9fa; border-radius: 6px; color: #666; margin: 0;">
                            <?= date('F d, Y', strtotime($user['created_at'])) ?>
                        </p>
                    </div>
                    
                    <input type="hidden" name="update_profile" value="1" />
                    <button type="submit" style="padding: 12px 24px; background: var(--cyan); color: var(--navy); border: none; border-radius: 6px; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s ease; margin-top: 10px;">
                        Save Changes
                    </button>
                </form>
                
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid var(--border);">
                    <p style="color: #999; font-size: 13px; margin: 0;">
                        Need to change your password? <a href="settings.php" style="color: var(--cyan); text-decoration: none; font-weight: 600;">Go to Settings</a>
                    </p>
                </div>
            </div>
        </div>
    </main>
    
    <?php require_once 'includes/footer.php'; ?>
</body>
</html>
