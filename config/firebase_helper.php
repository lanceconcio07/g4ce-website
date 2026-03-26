<?php
// Firebase Helper Functions
require_once __DIR__ . '/firebase.php';

class FirebaseHelper {
    
    /**
     * Create a user in Firebase
     */
    public static function createUser($email, $password, $firstName, $lastName, $role = 'client', $phone = '') {
        $fb = getFirebaseDB();
        $email = strtolower(trim((string)$email));
        
        try {
            // We store users directly in Firestore for this PHP app flow.
            // Login validates against hashed password in this document.
            $uid = uniqid('user_', true);
            
            // Store user data
            $fb->set('users', $uid, [
                'id' => $uid,
                'email' => $email,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'phone' => $phone,
                'company' => '',
                'role' => $role,
                'password' => password_hash($password, PASSWORD_BCRYPT),
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            return $uid;
        } catch (Exception $e) {
            error_log("Firebase create user error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get user by email
     */
    public static function getUserByEmail($email) {
        $fb = getFirebaseDB();
        $email = strtolower(trim((string)$email));

        // Primary path: indexed query
        $users = $fb->query('users', 'email', $email);
        if (!empty($users)) {
            return $users[0];
        }

        // Fallback path: scan collection (helps when query index/rules mismatch)
        $allUsers = $fb->getAll('users');
        foreach ($allUsers as $user) {
            if (strtolower((string)($user['email'] ?? '')) === $email) {
                return $user;
            }
        }
        return null;
    }
    
    /**
     * Get user by ID
     */
    public static function getUser($userId) {
        $fb = getFirebaseDB();
        return $fb->get('users', $userId);
    }
    
    /**
     * Create booking
     */
    public static function createBooking($data) {
        $fb = getFirebaseDB();
        
        $data['status'] = $data['status'] ?? 'pending';
        $data['created_at'] = date('Y-m-d H:i:s');
        
        return $fb->create('bookings', $data);
    }
    
    /**
     * Get all pending bookings
     */
    public static function getPendingBookings() {
        $fb = getFirebaseDB();
        return $fb->query('bookings', 'status', 'pending');
    }
    
    /**
     * Update booking
     */
    public static function updateBooking($bookingId, $data) {
        $fb = getFirebaseDB();
        return $fb->update('bookings', $bookingId, $data);
    }
    
    /**
     * Create application
     */
    public static function createApplication($data) {
        $fb = getFirebaseDB();
        
        $data['status'] = $data['status'] ?? 'pending';
        $data['created_at'] = date('Y-m-d H:i:s');
        
        return $fb->create('applications', $data);
    }
    
    /**
     * Get all pending applications
     */
    public static function getPendingApplications() {
        $fb = getFirebaseDB();
        return $fb->query('applications', 'status', 'pending');
    }
    
    /**
     * Send message
     */
    public static function sendMessage($senderId, $receiverId, $message) {
        $fb = getFirebaseDB();
        
        return $fb->create('messages', [
            'sender_id' => $senderId,
            'receiver_id' => $receiverId,
            'message' => $message,
            'is_read' => false,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Send notification
     */
    public static function sendNotification($userId, $title, $message, $link = '#') {
        $fb = getFirebaseDB();
        
        return $fb->create('notifications', [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'link' => $link,
            'is_read' => false,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Get user messages
     */
    public static function getMessages($userId) {
        $fb = getFirebaseDB();
        $messages = $fb->getAll('messages');
        
        if (!is_array($messages)) {
            return [];
        }
        
        $userMessages = [];
        foreach ($messages as $key => $msg) {
            if ($msg['receiver_id'] == $userId || $msg['sender_id'] == $userId) {
                $msg['id'] = $key;
                $userMessages[] = $msg;
            }
        }
        
        usort($userMessages, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
        return $userMessages;
    }
    
    /**
     * Mark message as read
     */
    public static function markMessageRead($messageId) {
        $fb = getFirebaseDB();
        return $fb->update('messages', $messageId, ['is_read' => true]);
    }
    
    /**
     * Count unread messages
     */
    public static function getUnreadCount($userId) {
        $fb = getFirebaseDB();
        $messages = $fb->getAll('messages');
        
        if (!is_array($messages)) {
            return 0;
        }
        
        $unread = 0;
        foreach ($messages as $msg) {
            if ($msg['receiver_id'] == $userId && !$msg['is_read']) {
                $unread++;
            }
        }
        
        return $unread;
    }
}

?>
