# Quick Start Guide - Secure System Deployment

## Files Provided

### Documentation
- `VULNERABILITY_ASSESSMENT.md` - Complete vulnerability analysis
- `SECURITY_IMPROVEMENTS_SUMMARY.md` - Detailed fixes for each vulnerability
- `IMPLEMENTATION_GUIDE.md` - Step-by-step deployment guide
- `QUICK_START.md` - This file

### Secured PHP Files
- `login_SECURE.php` - Secure login with password hashing
- `dashboard_SECURE.php` - Secure dashboard with XSS protection
- `add_student_SECURE.php` - Secure form with input validation
- `delete_student_SECURE.php` - Secure deletion with CSRF token
- `logout_SECURE.php` - Secure logout
- `db_SECURE.php` - Improved database configuration

### Database
- `infosec_lab_SECURE.sql` - Normalized, secure schema

---

## 60-Second Setup

### 1. Create Database
```bash
mysql -u root -e "SOURCE infosec_lab_SECURE.sql"
```

### 2. Update Admin Password
```php
<?php
echo password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 10]);
// Output: $2y$10$...
?>
```

Copy the hash and run:
```sql
UPDATE users SET password='$2y$10$YOUR_HASH_HERE' WHERE username='admin';
```

### 3. Deploy Files
```bash
cp db_SECURE.php db.php
cp login_SECURE.php login.php
cp dashboard_SECURE.php dashboard.php
cp add_student_SECURE.php add_student.php
cp delete_student_SECURE.php delete_student.php
cp logout_SECURE.php logout.php
```

### 4. Update Database Configuration
Edit `db.php`:
```php
define('DB_NAME', 'infosec_lab_secure');
```

### 5. Test
```
URL: http://localhost/IT16/login.php
User: admin
Pass: admin123
```

---

## Key Security Features

### Authentication
✓ Password hashing with bcrypt  
✓ Session management with 30-min timeout  
✓ Session regeneration on login  
✓ Brute force protection (5 attempts/15 min)

### Data Protection
✓ SQL injection prevention (prepared statements)  
✓ XSS protection (output escaping)  
✓ CSRF protection (token validation)  
✓ Input validation (regex patterns)

### Database
✓ Schema normalization  
✓ Foreign key constraints  
✓ Unique constraints  
✓ NOT NULL on critical fields

### Operations
✓ Error logging  
✓ Audit trail capability  
✓ Session tracking  
✓ Backup recommendations

---

## Testing Checklist

- [ ] Login with admin/admin123 works
- [ ] SQL injection test fails: `admin' OR '1'='1`
- [ ] Add student with valid data succeeds
- [ ] Add student with invalid email fails
- [ ] Invalid edit attempts are rejected
- [ ] Add student XSS payload stored safely
- [ ] Delete button works with CSRF token
- [ ] Direct delete URL (GET) fails
- [ ] Session timeout after 30 minutes
- [ ] Logout clears session

---

## File Mapping

| Original | Secure Version | Status |
|---|---|---|
| login.php | login_SECURE.php | ✓ Fixed |
| dashboard.php | dashboard_SECURE.php | ✓ Fixed |
| add_student.php | add_student_SECURE.php | ✓ Fixed |
| delete_student.php | delete_student_SECURE.php | ✓ Fixed |
| logout.php | logout_SECURE.php | ✓ Enhanced |
| db.php | db_SECURE.php | ✓ Improved |
| (none) | infosec_lab_SECURE.sql | ✓ New |

---

## Vulnerabilities Fixed

| # | Issue | Fixed | Evidence |
|---|---|---|---|
| 1 | SQL Injection | Yes | Prepared statements in all files |
| 2 | Plaintext Passwords | Yes | password_hash() + bcrypt |
| 3 | No Input Validation | Yes | Regex validation in add_student_SECURE.php |
| 4 | XSS | Yes | htmlspecialchars() in dashboard_SECURE.php |
| 5 | No Access Control | Yes | Session checks in all protected pages |
| 6 | IDOR | Yes | POST method + verification |
| 7 | No CSRF | Yes | Tokens in forms |
| 8 | No HTTPS | Recommended | See IMPLEMENTATION_GUIDE |
| 9 | Session Issues | Yes | Timeout + regeneration |
| 10 | No Rate Limit | Yes | 5 attempts/15 min lockout |
| 11 | Data Redundancy | Yes | Normalized schema |
| 12 | No FK Constraints | Yes | Foreign keys added |
| 13 | NULL Fields | Yes | NOT NULL constraints |

---

## Important Security Settings

### Session Timeout
**File:** `login_SECURE.php`, `dashboard_SECURE.php`
```php
$session_timeout = 30 * 60;  // 30 minutes
```

Change to: `$session_timeout = 60 * 60;` for 1 hour

### Rate Limiting
**File:** `login_SECURE.php`
```php
$max_attempts = 5;          // Failed attempts
$lockout_time = 15 * 60;    // 15 minutes
```

Change lockout: `$lockout_time = 30 * 60;` for 30 minutes

### Password Requirements
Currently accepts any password. For production, add:
```php
function isStrongPassword($password) {
    return strlen($password) >= 12 
        && preg_match('/[a-z]/', $password)
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[0-9]/', $password)
        && preg_match('/[!@#$%^&*]/', $password);
}
```

---

## Common Configurations

### For HTTPS (Recommended)
Update `db_SECURE.php`:
```php
ini_set('session.cookie_secure', 1);  // Enable HTTPS only
```

### For Custom Session Name
Update `db_SECURE.php`:
```php
ini_set('session.name', 'SECURE_APP');
```

### For Production Database User
Create limited user:
```sql
CREATE USER 'app'@'localhost' IDENTIFIED BY 'strong_password';
GRANT SELECT, INSERT, UPDATE, DELETE ON infosec_lab_secure.* TO 'app'@'localhost';
FLUSH PRIVILEGES;
```

Update `db_SECURE.php`:
```php
define('DB_USER', 'app');
define('DB_PASS', 'strong_password');
```

---

## Troubleshooting

### "Access denied for user 'root'@'localhost'"
- Check MySQL is running
- Verify credentials in `db.php`
- Ensure database was created: `SHOW DATABASES;`

### "Headers already sent"
- Remove any whitespace before `<?php`
- Check for BOM (Byte Order Mark) in file

### "CSRF token mismatch"
- Ensure cookies enabled in browser
- Clear browser cookies and retry
- Check if form method is POST

### "Too many login attempts"
- Wait 15 minutes for lockout to expire
- Or reset in database: `DELETE FROM sessions WHERE user_id=1;`

### "Session timeout"
- Normal after 30 minutes inactivity
- Clear browser cookies and login again

---

## Backup Procedure

### Weekly Backup
```bash
mysqldump -u root infosec_lab_secure > backup_$(date +%Y%m%d).sql
```

### Restore from Backup
```bash
mysql -u root infosec_lab_secure < backup_20240115.sql
```

---

## What to Do Next

1. **Review** `VULNERABILITY_ASSESSMENT.md` for complete analysis
2. **Study** `SECURITY_IMPROVEMENTS_SUMMARY.md` for each fix
3. **Follow** `IMPLEMENTATION_GUIDE.md` step-by-step
4. **Deploy** files to production following STEP 1-9
5. **Test** using the checklist above
6. **Monitor** error logs and audit trails

---

## Support References

- OWASP Top 10: https://owasp.org/Top10/
- OWASP Cheat Sheets: https://cheatsheetseries.owasp.org/
- NIST Guidelines: https://pages.nist.gov/800-63-3/
- PHP Security: https://www.php.net/manual/en/security.php

---

## Questions?

Refer to the detailed documentation:
- **Specific vulnerability?** → See `VULNERABILITY_ASSESSMENT.md`
- **How is it fixed?** → See `SECURITY_IMPROVEMENTS_SUMMARY.md`
- **How to deploy?** → See `IMPLEMENTATION_GUIDE.md`
- **Quick reference?** → You're reading it!

---

