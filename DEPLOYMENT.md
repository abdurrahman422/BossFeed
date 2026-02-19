# BD Feed - Deployment Guide

This guide provides step-by-step instructions for deploying the BD Feed website to production.

## Prerequisites

- PHP 7.4 or higher (8.0+ recommended)
- MySQL 5.7+ or MariaDB 10.3+
- Apache 2.4+ or Nginx
- SSL certificate (Let's Encrypt recommended)
- SSH access to server

## Required PHP Extensions

Ensure these PHP extensions are installed:
- `pdo_mysql` - Database connectivity
- `openssl` - Encryption and security
- `gd` or `imagick` - Image processing
- `mbstring` - String handling
- `json` - JSON support
- `curl` - HTTP requests
- `fileinfo` - File type detection

Install on Ubuntu/Debian:
```bash
sudo apt-get install php-pdo-mysql php-openssl php-gd php-mbstring php-curl php-fileinfo
```

## Step 1: Database Setup

1. **Create Database**
   ```sql
   CREATE DATABASE bdfeed_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'bdfeed_user'@'localhost' IDENTIFIED BY 'strong_password_here';
   GRANT ALL PRIVILEGES ON bdfeed_db.* TO 'bdfeed_user'@'localhost';
   FLUSH PRIVILEGES;
   ```

2. **Import Schema**
   ```bash
   mysql -u bdfeed_user -p bdfeed_db < db/schema.sql
   ```

3. **Import Seed Data**
   ```bash
   mysql -u bdfeed_user -p bdfeed_db < db/seed.sql
   ```

## Step 2: Configuration

1. **Copy Configuration Template**
   ```bash
   cp config.example.php config.php
   ```

2. **Edit `config.php`** with your actual values:
   - Database credentials
   - Site URL (your domain)
   - Secret keys (generate strong random strings)
   - Payment gateway keys (Stripe, bKash)
   - SMTP settings (for email)

3. **Generate Secret Keys**
   ```bash
   # Generate 32-character secret key
   openssl rand -hex 32
   ```

## Step 3: File Uploads & Permissions

1. **Create Upload Directories**
   ```bash
   mkdir -p uploads/products uploads/categories
   mkdir -p logs backups
   ```

2. **Set Permissions**
   ```bash
   chmod 755 uploads logs backups
   chmod 644 config.php
   chown -R www-data:www-data uploads logs backups
   ```

3. **Ensure Upload Directory is Writable**
   ```bash
   chmod 775 uploads/products uploads/categories
   ```

## Step 4: Apache Configuration

### .htaccess Setup

Ensure `.htaccess` files are enabled in Apache:
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### Virtual Host Configuration

Create `/etc/apache2/sites-available/bdfeed.conf`:

```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com
    
    DocumentRoot /var/www/bdfeed
    
    <Directory /var/www/bdfeed>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/bdfeed-error.log
    CustomLog ${APACHE_LOG_DIR}/bdfeed-access.log combined
</VirtualHost>
```

Enable site:
```bash
sudo a2ensite bdfeed.conf
sudo systemctl reload apache2
```

## Step 5: SSL Certificate (Let's Encrypt)

Install Certbot:
```bash
sudo apt-get install certbot python3-certbot-apache
```

Obtain SSL certificate:
```bash
sudo certbot --apache -d yourdomain.com -d www.yourdomain.com
```

Certbot will automatically configure HTTPS and redirect HTTP to HTTPS.

## Step 6: Force HTTPS

Uncomment HTTPS redirect in `.htaccess` files:
- Root `.htaccess`
- `admin/.htaccess`

Or configure in Apache virtual host:
```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

Update `config.php`:
```php
ini_set('session.cookie_secure', 1); // Enable after HTTPS is set up
```

## Step 7: First Admin Login

1. Default admin credentials:
   - **Email:** `admin@bdfeed.com`
   - **Password:** `Admin@123`

2. **IMPORTANT:** Change password immediately after first login:
   - Go to Admin Panel → Profile → Change Password

3. Update admin email in `users` table if needed:
   ```sql
   UPDATE users SET email = 'your-email@domain.com' WHERE role = 'admin';
   ```

## Step 8: Configure Payment Gateways

### Stripe (Test Mode)

1. Get test keys from [Stripe Dashboard](https://dashboard.stripe.com/test/apikeys)
2. Update `config.php`:
   ```php
   define('STRIPE_TEST_MODE', true);
   define('STRIPE_TEST_PUBLISHABLE_KEY', 'pk_test_...');
   define('STRIPE_TEST_SECRET_KEY', 'sk_test_...');
   ```
3. For production, switch to live keys and set `STRIPE_TEST_MODE = false`

### bKash (Sandbox)

1. Register at [bKash Developer Portal](https://developer.bkash.com)
2. Get sandbox credentials
3. Update `config.php` with bKash app key and secret
4. For production, switch to live credentials

## Step 9: Configure Email (SMTP)

### Gmail SMTP Example

1. Enable 2-Step Verification on Gmail account
2. Generate App Password: Google Account → Security → App Passwords
3. Update `config.php`:
   ```php
   define('SMTP_ENABLED', true);
   define('SMTP_HOST', 'smtp.gmail.com');
   define('SMTP_PORT', 587);
   define('SMTP_SECURE', 'tls');
   define('SMTP_USERNAME', 'your-email@gmail.com');
   define('SMTP_PASSWORD', 'your-app-password');
   define('SMTP_FROM_EMAIL', 'noreply@bdfeed.com');
   define('SMTP_FROM_NAME', 'BD Feed');
   ```

### Other SMTP Providers

- **SendGrid**: Use `smtp.sendgrid.net`, port 587
- **Mailgun**: Use `smtp.mailgun.org`, port 587
- **Custom SMTP**: Update host, port, and credentials

## Step 10: Database Backups (Cron Job)

Set up automatic daily backups:

1. Create backup script `backup-db.sh`:
   ```bash
   #!/bin/bash
   BACKUP_DIR="/var/www/bdfeed/backups"
   DB_NAME="bdfeed_db"
   DB_USER="bdfeed_user"
   DB_PASS="your_password"
   DATE=$(date +%Y%m%d_%H%M%S)
   
   mysqldump -u $DB_USER -p$DB_PASS $DB_NAME > $BACKUP_DIR/db_backup_$DATE.sql
   
   # Keep only last 30 days
   find $BACKUP_DIR -name "db_backup_*.sql" -mtime +30 -delete
   ```

2. Make executable:
   ```bash
   chmod +x backup-db.sh
   ```

3. Add to crontab:
   ```bash
   crontab -e
   # Run daily at 2 AM
   0 2 * * * /var/www/bdfeed/backup-db.sh
   ```

## Step 11: Security Hardening

1. **File Permissions**
   ```bash
   # Restrict config.php
   chmod 600 config.php
   chown www-data:www-data config.php
   ```

2. **Hide Sensitive Files**
   Ensure `.htaccess` prevents access to:
   - `config.php`
   - `db/` directory
   - `includes/` directory

3. **Disable PHP Execution in Uploads**
   Create `uploads/.htaccess`:
   ```apache
   php_flag engine off
   ```

4. **Update PHP Settings** (`php.ini`):
   ```ini
   display_errors = Off
   log_errors = On
   expose_php = Off
   upload_max_filesize = 5M
   post_max_size = 5M
   max_execution_time = 30
   ```

## Step 12: Performance Optimization

1. **Enable OPcache** (PHP)
   ```ini
   opcache.enable=1
   opcache.memory_consumption=128
   ```

2. **Enable Gzip Compression**
   Add to `.htaccess`:
   ```apache
   <IfModule mod_deflate.c>
       AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript
   </IfModule>
   ```

3. **Browser Caching**
   ```apache
   <IfModule mod_expires.c>
       ExpiresActive On
       ExpiresByType image/jpeg "access plus 1 year"
       ExpiresByType image/png "access plus 1 year"
       ExpiresByType text/css "access plus 1 month"
       ExpiresByType application/javascript "access plus 1 month"
   </IfModule>
   ```

## Step 13: Testing Checklist

- [ ] Admin login works
- [ ] Create product via admin panel
- [ ] Upload product image
- [ ] Place test order from frontend
- [ ] Payment processing (test mode)
- [ ] Order status update in admin
- [ ] Email notifications sent
- [ ] Database backup works
- [ ] SSL certificate valid
- [ ] All pages load correctly
- [ ] Mobile responsive
- [ ] File uploads work

## Step 14: Monitoring

1. **Error Logs**
   - Check `/var/log/apache2/bdfeed-error.log`
   - Check `logs/php-errors.log`

2. **Database Monitoring**
   - Monitor slow queries
   - Check disk space

3. **Security Updates**
   - Keep PHP, MySQL, and server packages updated
   - Regularly review admin logs for suspicious activity

## Troubleshooting

### Database Connection Error
- Verify credentials in `config.php`
- Check MySQL service is running
- Verify user has proper permissions

### File Upload Fails
- Check directory permissions (775)
- Verify PHP `upload_max_filesize` and `post_max_size`
- Check disk space

### Admin Login Not Working
- Clear browser cookies
- Check session directory is writable
- Verify admin user exists in database

### SSL Certificate Issues
- Verify domain DNS is correct
- Ensure port 443 is open
- Check certificate renewal cron job

## Support

For issues or questions:
1. Check error logs
2. Review `TESTING.md` for test procedures
3. Verify all configuration values are correct

## Post-Deployment

1. Change default admin password
2. Configure payment gateways (production keys)
3. Set up email notifications
4. Test full order flow
5. Configure regular backups
6. Set up monitoring/alerting

---

**Security Reminder:** Never commit `config.php` to version control. Always use `config.example.php` as a template.

