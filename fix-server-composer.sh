#!/bin/bash

# BSMS Server Composer Fix Script
# This script fixes the missing symfony/deprecation-contracts error on the server

echo "=== BSMS Server Composer Fix Script ==="
echo "Starting server fix process..."

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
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

# Check if we're in the right directory
if [ ! -f "composer.json" ]; then
    print_error "composer.json not found! Please run this script from the project root directory."
    exit 1
fi

print_status "Found composer.json - proceeding with fix..."

# Step 1: Backup existing vendor directory (if it exists)
if [ -d "vendor" ]; then
    print_warning "Backing up existing vendor directory..."
    mv vendor vendor_backup_$(date +%Y%m%d_%H%M%S)
    print_status "Vendor directory backed up successfully."
fi

# Step 2: Remove composer.lock to ensure fresh install
if [ -f "composer.lock" ]; then
    print_warning "Removing composer.lock for fresh dependency resolution..."
    rm composer.lock
fi

# Step 3: Clear Composer cache
print_status "Clearing Composer cache..."
composer clear-cache

# Step 4: Install dependencies
print_status "Installing dependencies with Composer..."
composer install --no-dev --optimize-autoloader --no-interaction

# Check if installation was successful
if [ $? -eq 0 ]; then
    print_status "Dependencies installed successfully!"
else
    print_error "Composer install failed!"
    exit 1
fi

# Step 5: Verify critical files exist
print_status "Verifying critical files..."

CRITICAL_FILES=(
    "vendor/autoload.php"
    "vendor/symfony/deprecation-contracts/function.php"
    "vendor/composer/autoload_real.php"
    "vendor/composer/autoload_static.php"
)

for file in "${CRITICAL_FILES[@]}"; do
    if [ -f "$file" ]; then
        print_status "✓ $file exists"
    else
        print_error "✗ $file is missing!"
        exit 1
    fi
done

# Step 6: Set proper permissions
print_status "Setting proper permissions..."
chmod -R 755 vendor/
chmod -R 755 storage/
chmod -R 755 bootstrap/cache/

# Step 7: Clear Laravel caches
print_status "Clearing Laravel caches..."
php artisan config:clear 2>/dev/null || print_warning "Could not clear config cache"
php artisan cache:clear 2>/dev/null || print_warning "Could not clear application cache"
php artisan route:clear 2>/dev/null || print_warning "Could not clear route cache"
php artisan view:clear 2>/dev/null || print_warning "Could not clear view cache"

# Step 8: Generate application key if needed
if [ ! -f ".env" ]; then
    print_warning ".env file not found. Creating from .env.example..."
    if [ -f ".env.example" ]; then
        cp .env.example .env
        php artisan key:generate
        print_status "Application key generated."
    else
        print_error ".env.example not found! Please create .env file manually."
    fi
fi

# Step 9: Optimize for production
print_status "Optimizing for production..."
php artisan config:cache 2>/dev/null || print_warning "Could not cache config"
php artisan route:cache 2>/dev/null || print_warning "Could not cache routes"
php artisan view:cache 2>/dev/null || print_warning "Could not cache views"

print_status "=== Server Composer Fix Complete! ==="
print_status "Your Laravel application should now work properly."
print_status "If you still encounter issues, check the Laravel logs in storage/logs/"

# Final verification
print_status "Running final verification..."
php -r "
try {
    require 'vendor/autoload.php';
    echo '✓ Autoloader working correctly\n';
} catch (Exception \$e) {
    echo '✗ Autoloader error: ' . \$e->getMessage() . '\n';
    exit(1);
}
"

echo ""
print_status "Script completed successfully!"
