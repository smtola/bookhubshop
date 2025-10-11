# BSMS Server Composer Fix - Manual Instructions

## Problem Analysis
Your server is missing the `symfony/deprecation-contracts` package, which is a critical dependency for Laravel 11. The error occurs because:

1. The Composer autoloader is trying to load `/home/somtolas/public_html/vendor/symfony/deprecation-contracts/function.php`
2. This file doesn't exist on your server
3. The vendor directory is incomplete or corrupted

## Solution Options

### Option 1: Automated Fix (Recommended)
Upload the `fix-server-composer.sh` script to your server and run it:

```bash
# Upload the script to your server
scp fix-server-composer.sh somtolas@your-server:/home/somtolas/public_html/

# SSH into your server
ssh somtolas@your-server

# Navigate to project directory
cd /home/somtolas/public_html

# Make script executable and run it
chmod +x fix-server-composer.sh
./fix-server-composer.sh
```

### Option 2: Manual Fix Steps

#### Step 1: SSH into your server
```bash
ssh somtolas@your-server
cd /home/somtolas/public_html
```

#### Step 2: Backup and remove existing vendor directory
```bash
# Backup existing vendor (if it exists)
mv vendor vendor_backup_$(date +%Y%m%d_%H%M%S)

# Remove composer.lock for fresh install
rm composer.lock
```

#### Step 3: Install dependencies
```bash
# Clear Composer cache
composer clear-cache

# Install dependencies
composer install --no-dev --optimize-autoloader --no-interaction
```

#### Step 4: Verify critical files exist
```bash
# Check if critical files are present
ls -la vendor/symfony/deprecation-contracts/function.php
ls -la vendor/autoload.php
ls -la vendor/composer/autoload_real.php
```

#### Step 5: Set proper permissions
```bash
chmod -R 755 vendor/
chmod -R 755 storage/
chmod -R 755 bootstrap/cache/
```

#### Step 6: Clear Laravel caches
```bash
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear
```

#### Step 7: Optimize for production
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Option 3: Upload Vendor Directory from Local

If Composer is not available on your server:

#### Step 1: From your local machine
```bash
cd /Users/haru/Documents/Privacy-Local/SOMTOLA/senghong/BSMS

# Create a compressed archive of vendor directory
tar -czf vendor.tar.gz vendor/

# Upload to server
scp vendor.tar.gz somtolas@your-server:/home/somtolas/public_html/
```

#### Step 2: On your server
```bash
cd /home/somtolas/public_html

# Extract vendor directory
tar -xzf vendor.tar.gz

# Set permissions
chmod -R 755 vendor/

# Clean up
rm vendor.tar.gz
```

## Verification Steps

After applying any of the above solutions, verify the fix:

1. **Check if the file exists:**
   ```bash
   ls -la /home/somtolas/public_html/vendor/symfony/deprecation-contracts/function.php
   ```

2. **Test the autoloader:**
   ```bash
   php -r "require 'vendor/autoload.php'; echo 'Autoloader working!';"
   ```

3. **Check your website:**
   Visit your website URL to see if the error is resolved.

## Common Issues and Solutions

### Issue: "composer: command not found"
**Solution:** Install Composer on your server:
```bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

### Issue: "Permission denied"
**Solution:** Fix permissions:
```bash
sudo chown -R somtolas:somtolas /home/somtolas/public_html/
chmod -R 755 /home/somtolas/public_html/
```

### Issue: "Memory limit exceeded"
**Solution:** Increase PHP memory limit:
```bash
# Add to .htaccess or php.ini
php_value memory_limit 512M
```

## Prevention for Future Deployments

1. **Always include vendor directory** in your deployment process
2. **Use Composer on server** for consistent dependency management
3. **Set up proper deployment scripts** to automate this process
4. **Monitor server logs** for similar issues

## Files to Upload to Server

Make sure these files are present on your server:
- `composer.json` ✓
- `composer.lock` ✓
- `vendor/` directory (complete)
- `.env` file (configured for production)
- All Laravel application files

## Support

If you continue to experience issues:
1. Check server error logs: `/home/somtolas/public_html/storage/logs/laravel.log`
2. Verify PHP version compatibility (requires PHP 8.2+)
3. Ensure all file permissions are correct
4. Check if all required PHP extensions are installed
