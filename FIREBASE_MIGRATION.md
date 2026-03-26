# Firebase Realtime Database Migration Guide

## Setup Instructions

### 1. Install Dependencies
```bash
cd c:\xampp\htdocs\g4ce-website
composer install
```

### 2. Firebase Credentials Already Added
✓ The Firebase service account JSON is already at `config/firebase_credentials.json`

### 3. Firebase Structure (Collections & Rules)

Your Firebase Realtime Database should have this structure:

```
g4ce-website/
├── users/
│   ├── {userId}/
│   │   ├── id
│   │   ├── email
│   │   ├── first_name
│   │   ├── last_name
│   │   ├── phone
│   │   ├── company
│   │   ├── password (hashed)
│   │   ├── role (client/admin)
│   │   ├── created_at (timestamp)
│
├── bookings/
│   ├── {bookingId}/
│   │   ├── id
│   │   ├── user_id
│   │   ├── email
│   │   ├── full_name
│   │   ├── company
│   │   ├── phone
│   │   ├── service
│   │   ├── preferred_date
│   │   ├── preferred_time
│   │   ├── status (pending/confirmed/cancelled)
│   │   ├── created_at (timestamp)
│
├── applications/
│   ├── {appId}/
│   │   ├── id
│   │   ├── first_name
│   │   ├── last_name
│   │   ├── email
│   │   ├── phone
│   │   ├── position
│   │   ├── experience
│   │   ├── resume_path
│   │   ├── status (pending/approved/rejected)
│   │   ├── interview_date (optional)
│   │   ├── created_at (timestamp)
│
├── messages/
│   ├── {messageId}/
│   │   ├── id
│   │   ├── sender_id
│   │   ├── receiver_id
│   │   ├── message
│   │   ├── is_read
│   │   ├── created_at (timestamp)
│
├── notifications/
│   ├── {notifId}/
│   │   ├── id
│   │   ├── user_id
│   │   ├── title
│   │   ├── message
│   │   ├── link
│   │   ├── is_read
│   │   ├── created_at (timestamp)
```

### 4. Firebase Security Rules

Set these rules in Firebase Console → Database → Rules:

```json
{
  "rules": {
    "users": {
      "$uid": {
        ".read": "auth.uid == $uid || root.child('users').child(auth.uid).child('role').val() === 'admin'",
        ".write": "auth.uid == $uid",
        "password": {
          ".read": false
        }
      }
    },
    "bookings": {
      ".read": "auth != null",
      ".write": "auth != null",
      "$bookingId": {
        ".validate": "newData.hasChildren(['email', 'full_name', 'service'])"
      }
    },
    "applications": {
      ".read": "auth != null",
      ".write": "auth != null"
    },
    "messages": {
      ".read": "auth != null",
      ".write": "auth != null"
    },
    "notifications": {
      ".read": "auth != null",
      ".write": "root.child('users').child(auth.uid).child('role').val() === 'admin'"
    }
  }
}
```

## Usage Examples

### Connecting to Firebase

```php
<?php
require_once 'config/firebase.php';

$fb = getFirebaseDB();
$auth = getFirebaseAuth();
?>
```

### CRUD Operations

#### Create (Insert)
```php
$bookingId = $fb->create('bookings', [
    'email' => 'client@example.com',
    'full_name' => 'John Doe',
    'service' => 'Consulting',
    'status' => 'pending',
    'created_at' => date('Y-m-d H:i:s')
]);
```

#### Read (Get)
```php
$booking = $fb->get('bookings', $bookingId);
```

#### Update
```php
$fb->update('bookings', $bookingId, [
    'status' => 'confirmed'
]);
```

#### Delete
```php
$fb->delete('bookings', $bookingId);
```

#### Query
```php
$results = $fb->query('bookings', 'status', 'pending');
```

#### Get All
```php
$allBookings = $fb->getAll('bookings');
```

## Migration from MySQL to Firebase

### Step 1: Export MySQL Data
```sql
SELECT * FROM users;
SELECT * FROM bookings;
SELECT * FROM applications;
SELECT * FROM messages;
SELECT * FROM notifications;
```

### Step 2: Transform and Import

Create a migration script at `admin/migrate_to_firebase.php`:

```php
<?php
require_once '../config/db.php';
require_once '../config/firebase.php';

$fb = getFirebaseDB();

// Example: Migrate users
$users = getDB()->query('SELECT * FROM users')->fetchAll();

foreach ($users as $user) {
    $fb->set('users', $user['id'], [
        'id' => $user['id'],
        'email' => $user['email'],
        'first_name' => $user['first_name'],
        'last_name' => $user['last_name'],
        'phone' => $user['phone'] ?? '',
        'company' => $user['company'] ?? '',
        'password' => $user['password'],
        'role' => $user['role'],
        'created_at' => $user['created_at']
    ]);
}

echo "Users migrated!";
?>
```

## Updating Existing Code

### Old (MySQL):
```php
$stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();
```

### New (Firebase):
```php
$fb = getFirebaseDB();
$users = $fb->query('users', 'email', $email);
$user = !empty($users) ? $users[0] : null;
```

## Key Differences

| MySQL | Firebase |
|-------|----------|
| Tables | Collections (paths) |
| Rows | Documents (objects) |
| ID/Primary Key | Node keys |
| Transactions | Push operations |
| Joins | Denormalization |
| Indexes | orderByChild() |
| Queries | Limited to single field |

## Important Notes

1. **No Joins**: Firebase doesn't support joins. Denormalize your data if needed.
2. **Indexed Queries**: Only fields marked as indexed can be queried efficiently.
3. **Real-time**: Firebase automatically syncs data in real-time.
4. **Cost**: Charges per read/write/delete operations.
5. **Offline Support**: Firebase has offline persistence by default.

## Next Steps

1. Install composer dependencies: `composer install`
2. Verify Firebase credentials in `config/firebase_credentials.json`
3. Run security rules in Firebase Console
4. Create migration script to move data
5. Update your application code gradually
6. Test thoroughly before going production

## Support

For more info:
- [Firebase PHP SDK Docs](https://github.com/kreait/firebase-php)
- [Firebase Realtime Database Docs](https://firebase.google.com/docs/database)
