# Firebase Conversion Checklist ✓

## Files Created/Updated

- [x] `config/firebase.php` - Firebase database class & connection
- [x] `config/firebase_helper.php` - Helper functions for common operations
- [x] `config/db.php` - Updated to support Firebase
- [x] `admin/migrate_to_firebase.php` - Data migration tool
- [x] `admin/dashboard.php` - Added Firebase migration link
- [x] `FIREBASE_MIGRATION.md` - Detailed migration guide
- [x] `FIREBASE_SETUP.md` - Setup instructions
- [x] `composer.json` - Firebase PHP SDK already added

## Prerequisites

- [x] Firebase project created (`g4ce-website`)
- [x] Service account credentials generated & file added (`config/firebase_credentials.json`)
- [x] Realtime Database instance created
- [x] Database URL configured

## Installation Steps

### Step 1: Install Composer Dependencies
```bash
cd c:\xampp\htdocs\g4ce-website
composer install
```
This installs the Kreait Firebase PHP SDK.

### Step 2: Verify Firebase Setup
✓ Credentials file is at: `config/firebase_credentials.json`
✓ Database URL: `https://g4ce-website-default-rtdb.firebaseio.com`

### Step 3: Configure Firebase Security Rules
1. Go to Firebase Console: https://console.firebase.google.com/
2. Select project: `g4ce-website`
3. Go to: Realtime Database → Rules
4. Copy & paste the rules from `FIREBASE_MIGRATION.md`
5. Click "Publish"

### Step 4: Create Database Collections (Paths)
Firebase doesn't require pre-creating collections like SQL tables. They're created automaticallywhen you first write data. The migration tool will create them.

### Step 5: Run Data Migration
1. Go to Admin Panel: `http://localhost/g4ce-website/admin/dashboard.php`
2. Click "Firebase Migration" link in sidebar
3. Run migrations in order:
   - [ ] Migrate Users
   - [ ] Migrate Bookings
   - [ ] Migrate Applications
   - [ ] Migrate Messages
   - [ ] Migrate Notifications

### Step 6: Verify Data
1. Go to Firebase Console
2. Realtime Database → Data tab
3. Check that all collections have data

### Step 7: Update Application Code
Start migrating your PHP files to use Firebase:

**Before (MySQL):**
```php
$db = getDB();
$stmt = $db->prepare('SELECT * FROM bookings WHERE status = ?');
$stmt->execute(['pending']);
$bookings = $stmt->fetchAll();
```

**After (Firebase):**
```php
require_once 'config/firebase_helper.php';
$bookings = FirebaseHelper::getPendingBookings();
```

### Step 8: Test Functionality
- [ ] User login/registration
- [ ] Create booking
- [ ] Admin approves booking (email sent)
- [ ] Job application submitted
- [ ] Admin approves application (email sent)
- [ ] Messages between users
- [ ] Notifications trigger
- [ ] Dashboard displays correctly

### Step 9: Monitor Firebase Usage
1. Firebase Console → Analytics
2. Watch for high read/write counts
3. Optimize queries if needed

### Step 10: Keep MySQL as Backup
- Do NOT delete MySQL database for 7 days
- Keep credentials safe
- Document your Firebase setup

## Firebase Console Links

- **Project Dashboard**: https://console.firebase.google.com/
- **Realtime Database**: https://console.firebase.google.com/u/0/project/g4ce-website/database/data
- **Security Rules**: https://console.firebase.google.com/u/0/project/g4ce-website/database/rules
- **Authentication**: https://console.firebase.google.com/u/0/project/g4ce-website/authentication

## Common Firebase Operations

### Get Data
```php
$fb = getFirebaseDB();
$booking = $fb->get('bookings', $bookingId);
```

### Add Data
```php
$bookingId = $fb->create('bookings', [
    'email' => 'client@example.com',
    'status' => 'pending',
    'created_at' => date('Y-m-d H:i:s')
]);
```

### Update Data
```php
$fb->update('bookings', $bookingId, ['status' => 'confirmed']);
```

### Delete Data
```php
$fb->delete('bookings', $bookingId);
```

### Query Data
```php
$results = $fb->query('bookings', 'status', 'pending');
```

### Using Helper Functions
```php
use config\firebase_helper;

$pending = FirebaseHelper::getPendingBookings();
$bookings = FirebaseHelper::updateBooking($id, ['status' => 'confirmed']);
```

## Troubleshooting

### Firebase Connection Issues
- Check `config/firebase_credentials.json` exists and is readable
- Verify database URL is correct in Firebase console
- Check Firebase security rules allow access

### Data Not Saving
- Verify security rules are published
- Check that user has permission (check rules)
- Look at Firebase error logs

### Migration Tool Not Working
- Ensure MySQL is still running (needed for migration)
- Check both databases are accessible
- Verify credentials for both

### Slow Performance
- Check for too many nested queries
- Simplify complex queries
- Denormalize data if needed

## Pricing Information

Firebase Realtime Database pricing (as of 2024):
- **Spark Plan**: Free tier (generous for development)
  - 100 concurrent connections
  - 1 GB storage
  - Most features

- **Blaze Plan**: Pay-as-you-go
  - $1 per GB stored
  - $1 per GB downloaded
  - First 100,000 reads free per day
  - First 20,000 writes free per day
  - First 20,000 deletes free per day

For a small BPO site, the Spark plan should be sufficient.

## Security Best Practices

1. **Never expose credentials in code**
   - Credentials are server-side only
   - Never commit to public repos

2. **Use security rules**
   - Always validate in rules
   - Check user roles
   - Limit nested queries

3. **Validate data**
   - Server-side validation is crucial
   - Don't trust client submissions

4. **Monitor usage**
   - Set billing alerts
   - Watch for unexpected spikes
   - Track growth

## Rollback Plan

If you need to go back to MySQL:
1. Keep MySQL database intact for 7 days
2. Update `config/db.php` to use PDO again
3. Update code to use SQL instead of Firebase
4. Test thoroughly before deleting Firebase data

## Next: Code Updates Required

After migration, update these files to use Firebase:
- [ ] `process/register.php` - User registration
- [ ] `process/login.php` - User login
- [ ] `process/book.php` - Booking creation
- [ ] `process/apply.php` - Job application
- [ ] `process/send_message.php` - Messaging
- [ ] All views that fetch data

## Support

- [Firebase Docs](https://firebase.google.com/docs/database)
- [Firebase PHP SDK](https://github.com/kreait/firebase-php)
- See `FIREBASE_MIGRATION.md` for examples

---

**Status**: ✅ Setup Complete - Ready for Migration

**Last Updated**: 2024-03-27
**Firebase Project**: g4ce-website
**Database Type**: Realtime Database
