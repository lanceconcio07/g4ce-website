# G4CE Email SMTP Setup

## Configure GMAIL SMTP (Recommended)

### Step 1: Enable 2-Factor Authentication on your Gmail
1. Go to: https://myaccount.google.com/
2. Click "Security" (left menu)
3. Enable 2-Step Verification

### Step 2: Generate App Password
1. Go to: https://myaccount.google.com/apppasswords
2. Select "Mail" and "Windows Computer"
3. Generate password (16 character code)
4. Copy this password

### Step 3: Update config/email.php
Edit `config/email.php` and replace:
```php
$smtp_username = 'your-email@gmail.com';  // ← Your Gmail address
$smtp_password = 'your-app-password';      // ← The 16-char App Password
```

Example:
```php
$smtp_username = 'mycompany@gmail.com';
$smtp_password = 'abcd efgh ijkl mnop';  // (no spaces in actual use)
```

### Step 4: Test
Submit a job application > Admin approves > Should receive email!

---

## Alternative: Use Mailtrap (For Testing)

If Gmail doesn't work, use Mailtrap free service:

1. Go to: https://mailtrap.io
2. Sign up (free)
3. Create inbox
4. Get SMTP credentials from "Integrations" > "SMTP"
5. Replace in `config/email.php`:
   - Host: `smtp.mailtrap.io`
   - Port: `2525` (not 587)
   - Username: Your Mailtrap username
   - Password: Your Mailtrap password

---

## Ports Reference
- **Gmail SMTP**: port 587 (TLS)
- **Mailtrap**: port 2525
- **Standard SMTP**: port 25, 465, or 587

Done! Emails will now work. 🚀
