#!/bin/bash

# BSMS Server PHP Extension Fix Script
# This script fixes the missing PHP intl extension error on the server

echo "=== BSMS Server PHP Extension Fix Script ==="
echo "Starting PHP extension fix process..."

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

print_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

print_info() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

# Check if we're in the right directory
if [ ! -f "composer.json" ]; then
    print_error "composer.json not found! Please run this script from the project root directory."
    exit 1
fi

print_status "Found composer.json - proceeding with PHP extension fix..."

# Step 1: Check current PHP version and extensions
print_info "Checking PHP configuration..."
php --version
echo ""
print_info "Current PHP extensions:"
php -m | grep -E "(intl|mbstring|curl|openssl|pdo|json|zip|gd|xml)"
echo ""

# Step 2: Check if intl extension is available but not enabled
print_status "Checking for intl extension availability..."

# Check different possible locations for PHP configuration
PHP_INI_LOCATIONS=(
    "/opt/alt/php82/etc/php.ini"
    "/opt/alt/php82/link/conf/alt_php.ini"
    "/etc/php/8.2/apache2/php.ini"
    "/etc/php/8.2/cli/php.ini"
    "/etc/php.ini"
    "/usr/local/etc/php/php.ini"
)

ACTIVE_PHP_INI=""
for ini_file in "${PHP_INI_LOCATIONS[@]}"; do
    if [ -f "$ini_file" ]; then
        print_info "Found PHP ini file: $ini_file"
        ACTIVE_PHP_INI="$ini_file"
        break
    fi
done

if [ -z "$ACTIVE_PHP_INI" ]; then
    print_warning "Could not find PHP ini file automatically."
    print_info "Run 'php --ini' to see which files are used by PHP"
    php --ini
    echo ""
    print_info "Please manually edit the appropriate php.ini file to enable intl extension"
else
    print_status "Using PHP ini file: $ACTIVE_PHP_INI"
fi

# Step 3: Check if intl extension is commented out
if [ -n "$ACTIVE_PHP_INI" ]; then
    print_status "Checking intl extension status in $ACTIVE_PHP_INI..."
    
    if grep -q "^;extension=intl" "$ACTIVE_PHP_INI"; then
        print_warning "intl extension is commented out (disabled)"
        print_info "Attempting to enable intl extension..."
        
        # Create backup
        cp "$ACTIVE_PHP_INI" "${ACTIVE_PHP_INI}.backup.$(date +%Y%m%d_%H%M%S)"
        
        # Enable intl extension
        sed -i 's/^;extension=intl/extension=intl/' "$ACTIVE_PHP_INI"
        
        if [ $? -eq 0 ]; then
            print_status "✓ intl extension enabled in $ACTIVE_PHP_INI"
        else
            print_error "✗ Failed to enable intl extension"
        fi
    elif grep -q "^extension=intl" "$ACTIVE_PHP_INI"; then
        print_status "✓ intl extension is already enabled"
    else
        print_warning "intl extension not found in php.ini"
        print_info "Adding intl extension to php.ini..."
        echo "extension=intl" >> "$ACTIVE_PHP_INI"
        print_status "✓ intl extension added to $ACTIVE_PHP_INI"
    fi
fi

# Step 4: Alternative - Install intl extension if not available
print_status "Checking if intl extension can be installed..."

# Check if we can install PHP extensions
if command -v yum &> /dev/null; then
    PACKAGE_MANAGER="yum"
elif command -v apt-get &> /dev/null; then
    PACKAGE_MANAGER="apt"
elif command -v dnf &> /dev/null; then
    PACKAGE_MANAGER="dnf"
else
    PACKAGE_MANAGER="unknown"
fi

print_info "Package manager detected: $PACKAGE_MANAGER"

if [ "$PACKAGE_MANAGER" != "unknown" ]; then
    print_info "Attempting to install PHP intl extension..."
    
    case $PACKAGE_MANAGER in
        "yum"|"dnf")
            sudo $PACKAGE_MANAGER install -y php-intl
            ;;
        "apt")
            sudo apt-get update
            sudo apt-get install -y php-intl
            ;;
    esac
    
    if [ $? -eq 0 ]; then
        print_status "✓ PHP intl extension installed successfully"
    else
        print_warning "Could not install intl extension via package manager"
    fi
else
    print_warning "Unknown package manager. Please install intl extension manually."
fi

# Step 5: Restart web server if possible
print_status "Attempting to restart web server..."

# Try different web server restart commands
if command -v systemctl &> /dev/null; then
    if systemctl is-active --quiet httpd; then
        print_info "Restarting Apache..."
        sudo systemctl restart httpd
    elif systemctl is-active --quiet nginx; then
        print_info "Restarting Nginx..."
        sudo systemctl restart nginx
    elif systemctl is-active --quiet apache2; then
        print_info "Restarting Apache2..."
        sudo systemctl restart apache2
    fi
elif command -v service &> /dev/null; then
    if service httpd status &> /dev/null; then
        print_info "Restarting Apache..."
        sudo service httpd restart
    elif service nginx status &> /dev/null; then
        print_info "Restarting Nginx..."
        sudo service nginx restart
    elif service apache2 status &> /dev/null; then
        print_info "Restarting Apache2..."
        sudo service apache2 restart
    fi
else
    print_warning "Could not restart web server automatically. Please restart manually."
fi

# Step 6: Verify intl extension is working
print_status "Verifying intl extension..."
sleep 2

if php -m | grep -q "intl"; then
    print_status "✓ intl extension is now loaded!"
else
    print_error "✗ intl extension is still not loaded"
    print_info "You may need to restart your web server manually"
fi

# Step 7: Try Composer install with ignore platform requirements as fallback
print_status "Attempting Composer install..."

# First try normal install
composer install --no-dev --optimize-autoloader --no-interaction

if [ $? -ne 0 ]; then
    print_warning "Normal Composer install failed. Trying with platform requirements ignored..."
    composer install --no-dev --optimize-autoloader --no-interaction --ignore-platform-req=ext-intl
    
    if [ $? -eq 0 ]; then
        print_status "✓ Composer install completed with platform requirements ignored"
        print_warning "Note: Some features may not work properly without intl extension"
    else
        print_error "✗ Composer install failed even with platform requirements ignored"
    fi
else
    print_status "✓ Composer install completed successfully!"
fi

# Step 8: Set proper permissions
print_status "Setting proper permissions..."
chmod -R 755 vendor/ 2>/dev/null || print_warning "Could not set vendor permissions"
chmod -R 755 storage/ 2>/dev/null || print_warning "Could not set storage permissions"
chmod -R 755 bootstrap/cache/ 2>/dev/null || print_warning "Could not set bootstrap/cache permissions"

# Step 9: Clear Laravel caches
print_status "Clearing Laravel caches..."
php artisan config:clear 2>/dev/null || print_warning "Could not clear config cache"
php artisan cache:clear 2>/dev/null || print_warning "Could not clear application cache"
php artisan route:clear 2>/dev/null || print_warning "Could not clear route cache"
php artisan view:clear 2>/dev/null || print_warning "Could not clear view cache"

print_status "=== PHP Extension Fix Complete! ==="
print_status "Your Laravel application should now work properly."

# Final verification
print_status "Running final verification..."
php -r "
try {
    require 'vendor/autoload.php';
    echo '✓ Autoloader working correctly\n';
    
    if (extension_loaded('intl')) {
        echo '✓ intl extension is loaded\n';
    } else {
        echo '⚠ intl extension is not loaded - some features may not work\n';
    }
} catch (Exception \$e) {
    echo '✗ Autoloader error: ' . \$e->getMessage() . '\n';
    exit(1);
}
"

echo ""
print_status "Script completed!"
print_info "If you still have issues, check:"
print_info "1. Web server error logs"
print_info "2. PHP error logs"
print_info "3. Laravel logs in storage/logs/"
