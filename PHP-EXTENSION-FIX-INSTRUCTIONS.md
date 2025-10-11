# BSMS Server PHP Extension Fix - Manual Instructions

## Problem Analysis
Your server is missing the PHP `intl` extension, which is required by Filament. The error occurs because:

1. Filament requires `ext-intl` (PHP Internationalization extension)
2. This extension is not installed or enabled on your server
3. Without it, Composer cannot install the required packages

## Quick Fix Options

### Option 1: Enable intl Extension (Recommended)

#### Step 1: SSH into your server
```bash
ssh somtolas@your-server
cd /home/somtolas/public_html
```

#### Step 2: Check PHP configuration
```bash
# Check which PHP ini files are being used
php --ini

# Check if intl extension is available
php -m | grep intl
```

#### Step 3: Enable intl extension
```bash
# Edit the main PHP ini file (usually one of these)
sudo nano /opt/alt/php82/etc/php.ini
# OR
sudo nano /opt/alt/php82/link/conf/alt_php.ini

# Find the line with intl extension and uncomment it:
# Change: ;extension=intl
# To:     extension=intl

# Save and exit (Ctrl+X, then Y, then Enter)
```

#### Step 4: Install intl extension if not available
```bash
# For CentOS/RHEL/Rocky Linux
sudo yum install php-intl

# For Ubuntu/Debian
sudo apt-get update
sudo apt-get install php-intl

# For AlmaLinux/Rocky Linux 8+
sudo dnf install php-intl
```

#### Step 5: Restart web server
```bash
# Restart Apache
sudo systemctl restart httpd
# OR
sudo systemctl restart apache2

# Restart Nginx (if using)
sudo systemctl restart nginx
```

#### Step 6: Verify extension is loaded
```bash
php -m | grep intl
```

#### Step 7: Run Composer install
```bash
composer install --no-dev --optimize-autoloader --no-interaction
```

### Option 2: Use Automated Script (Easiest)

Upload and run the automated script:

```bash
# Upload the script to your server
scp fix-php-extensions.sh somtolas@your-server:/home/somtolas/public_html/

# SSH into your server and run the fix
ssh somtolas@your-server
cd /home/somtolas/public_html
chmod +x fix-php-extensions.sh
./fix-php-extensions.sh
```

### Option 3: Ignore Platform Requirements (Temporary Fix)

If you cannot enable the intl extension immediately:

```bash
# Install with platform requirements ignored
composer install --no-dev --optimize-autoloader --no-interaction --ignore-platform-req=ext-intl

# Set proper permissions
chmod -R 755 vendor/ storage/ bootstrap/cache/

# Clear Laravel caches
php artisan config:clear
php artisan cache:clear
```

**Note:** This will allow the installation to proceed, but some Filament features may not work properly without the intl extension.

## Server-Specific Instructions

### For cPanel/WHM Servers
```bash
# Enable intl extension in cPanel
# 1. Login to cPanel
# 2. Go to "Select PHP Version" or "PHP Selector"
# 3. Enable "intl" extension
# 4. Save changes
```

### For DirectAdmin Servers
```bash
# Edit PHP configuration
sudo nano /usr/local/directadmin/data/users/somtolas/php.ini

# Add or uncomment:
extension=intl

# Restart Apache
sudo systemctl restart httpd
```

### For Custom VPS/Dedicated Servers
```bash
# Install PHP intl extension
sudo yum install php-intl php82-php-intl

# Enable in php.ini
echo "extension=intl" | sudo tee -a /opt/alt/php82/etc/php.ini

# Restart services
sudo systemctl restart httpd
```

## Verification Steps

After applying any solution:

1. **Check if intl extension is loaded:**
   ```bash
   php -m | grep intl
   ```

2. **Test Composer install:**
   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   ```

3. **Check your website:**
   Visit your website URL to see if the error is resolved.

4. **Test Filament functionality:**
   Try accessing your Filament admin panel to ensure it works properly.

## Common Issues and Solutions

### Issue: "Permission denied" when editing php.ini
**Solution:** Use sudo or contact your hosting provider to enable the extension.

### Issue: "Package not found" when installing php-intl
**Solution:** Update package repositories first:
```bash
sudo yum update
# OR
sudo apt-get update
```

### Issue: "Extension still not loaded after restart"
**Solution:** Check if the extension file exists:
```bash
# Find intl extension file
find /opt/alt/php82 -name "*intl*" -type f
# OR
find /usr/lib/php -name "*intl*" -type f
```

### Issue: "Web server won't restart"
**Solution:** Check web server status and logs:
```bash
sudo systemctl status httpd
sudo tail -f /var/log/httpd/error_log
```

## Alternative: Contact Hosting Provider

If you cannot enable the intl extension yourself, contact your hosting provider and ask them to:

1. Enable the PHP `intl` extension for your account
2. Restart the web server
3. Verify the extension is loaded

## Prevention for Future Deployments

1. **Check PHP extensions** before deploying Laravel applications
2. **Document required extensions** in your deployment checklist
3. **Use proper hosting** that supports all required PHP extensions
4. **Test locally** with the same PHP version and extensions as production

## Required PHP Extensions for Laravel + Filament

Make sure these extensions are enabled on your server:
- ✅ `intl` (Internationalization)
- ✅ `mbstring` (Multibyte String)
- ✅ `curl` (Client URL Library)
- ✅ `openssl` (OpenSSL)
- ✅ `pdo` (PHP Data Objects)
- ✅ `json` (JSON)
- ✅ `zip` (ZIP)
- ✅ `gd` (Image Processing)
- ✅ `xml` (XML)

## Support

If you continue to experience issues:
1. Check server error logs: `/var/log/httpd/error_log` or `/var/log/nginx/error.log`
2. Check PHP error logs: `/var/log/php_errors.log`
3. Verify all required PHP extensions are installed
4. Contact your hosting provider for assistance
