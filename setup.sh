#!/bin/bash

# SVMS Setup Script
# This script automates the setup process for the Student Vote Management System

echo "=========================================="
echo "SVMS - Student Vote Management System"
echo "Automated Setup Script"
echo "=========================================="
echo ""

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

print_header() {
    echo -e "${BLUE}$1${NC}"
}

# Check if running as root
if [[ $EUID -eq 0 ]]; then
   print_warning "This script should not be run as root for security reasons."
   read -p "Do you want to continue? (y/N): " -n 1 -r
   echo
   if [[ ! $REPLY =~ ^[Yy]$ ]]; then
       exit 1
   fi
fi

# Check system requirements
print_header "Checking System Requirements..."

# Check PHP version
if command -v php &> /dev/null; then
    PHP_VERSION=$(php -r "echo PHP_VERSION;")
    print_status "PHP version: $PHP_VERSION"
    
    # Check if PHP version is 7.4 or higher
    if php -r "exit(version_compare(PHP_VERSION, '7.4.0', '>=') ? 0 : 1);"; then
        print_status "PHP version is compatible"
    else
        print_error "PHP 7.4 or higher is required. Current version: $PHP_VERSION"
        exit 1
    fi
else
    print_error "PHP is not installed or not in PATH"
    exit 1
fi

# Check MySQL
if command -v mysql &> /dev/null; then
    print_status "MySQL is available"
else
    print_error "MySQL is not installed or not in PATH"
    exit 1
fi

# Check Composer
if command -v composer &> /dev/null; then
    print_status "Composer is available"
else
    print_warning "Composer is not installed. Installing Composer..."
    
    # Download and install Composer
    curl -sS https://getcomposer.org/installer | php
    if [ $? -eq 0 ]; then
        sudo mv composer.phar /usr/local/bin/composer
        print_status "Composer installed successfully"
    else
        print_error "Failed to install Composer"
        exit 1
    fi
fi

# Create necessary directories
print_header "Creating Directory Structure..."

directories=(
    "uploads"
    "uploads/profiles"
    "uploads/documents"
    "logs"
    "config"
    "assets/images"
    "vendor"
)

for dir in "${directories[@]}"; do
    if [ ! -d "$dir" ]; then
        mkdir -p "$dir"
        print_status "Created directory: $dir"
    else
        print_status "Directory already exists: $dir"
    fi
done

# Set proper permissions
print_header "Setting File Permissions..."

# Set directory permissions
find . -type d -exec chmod 755 {} \;

# Set file permissions
find . -type f -exec chmod 644 {} \;

# Set executable permissions for scripts
chmod +x setup.sh
chmod +x install.php

# Set upload directory permissions
chmod 755 uploads/
chmod 755 uploads/profiles/
chmod 755 uploads/documents/
chmod 755 logs/

print_status "File permissions set successfully"

# Install PHP dependencies
print_header "Installing PHP Dependencies..."

if [ -f "composer.json" ]; then
    composer install --no-dev --optimize-autoloader
    if [ $? -eq 0 ]; then
        print_status "PHP dependencies installed successfully"
    else
        print_error "Failed to install PHP dependencies"
        exit 1
    fi
else
    print_warning "composer.json not found, skipping dependency installation"
fi

# Create sample configuration files
print_header "Creating Configuration Files..."

# Create .env file if it doesn't exist
if [ ! -f ".env" ]; then
    cat > .env << EOF
# SVMS Environment Configuration
APP_NAME="Student Vote Management System"
APP_VERSION="1.0.0"
APP_DEBUG=false
APP_URL="http://localhost/svms"

# Database Configuration
DB_HOST=localhost
DB_NAME=svms
DB_USER=root
DB_PASS=

# Security
JWT_SECRET=$(openssl rand -base64 32)
SESSION_TIMEOUT=3600

# Email Configuration
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USERNAME=
SMTP_PASSWORD=

# SMS Configuration
SMS_API_URL=https://www.sms.thepandoranetworks.com/API/send_sms/
SMS_USERNAME=
SMS_PASSWORD=
SMS_SENDER=SVMS

# File Upload
MAX_FILE_SIZE=5242880
UPLOAD_PATH=uploads/

# Timezone
TIMEZONE=Africa/Kampala
EOF
    print_status "Created .env file"
else
    print_status ".env file already exists"
fi

# Create logs directory and error log file
if [ ! -f "logs/php_errors.log" ]; then
    touch logs/php_errors.log
    chmod 666 logs/php_errors.log
    print_status "Created error log file"
fi

# Create default avatar if it doesn't exist
if [ ! -f "assets/images/default-avatar.png" ]; then
    # Create a simple SVG avatar as base64
    echo "data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgdmlld0JveD0iMCAwIDEwMCAxMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxjaXJjbGUgY3g9IjUwIiBjeT0iMzUiIHI9IjE1IiBmaWxsPSIjOUI4M0Y2Ii8+CjxwYXRoIGQ9Ik0yMCA4MEMyMCA2NS42NDA2IDMxLjY0MDYgNTQgNDYgNTRINDRDNTguMzU5NCA1NCA3MCA2NS42NDA2IDcwIDgwVjEwMEgyMFY4MFoiIGZpbGw9IiM5QjgzRjYiLz4KPC9zdmc+" > assets/images/default-avatar.png
    print_status "Created default avatar"
fi

# Database setup instructions
print_header "Database Setup Instructions"
echo ""
echo "To complete the setup, you need to:"
echo "1. Create a MySQL database named 'svms'"
echo "2. Import the database schema from database/schema.sql"
echo "3. Run the web installer at: http://your-domain/svms/install.php"
echo ""
echo "Or run these MySQL commands:"
echo "CREATE DATABASE svms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
echo "USE svms;"
echo "SOURCE database/schema.sql;"
echo ""

# Security recommendations
print_header "Security Recommendations"
echo ""
echo "1. Change default passwords after installation"
echo "2. Configure SSL/HTTPS for production use"
echo "3. Set up proper file permissions (755 for directories, 644 for files)"
echo "4. Configure firewall rules"
echo "5. Regular security updates"
echo "6. Backup database regularly"
echo ""

# Final status
print_header "Setup Complete!"
echo ""
print_status "SVMS has been set up successfully!"
echo ""
echo "Next steps:"
echo "1. Configure your web server to point to this directory"
echo "2. Set up your database and import the schema"
echo "3. Run the web installer: http://your-domain/svms/install.php"
echo "4. Configure email and SMS settings in the admin panel"
echo "5. Add your organizational structure and student data"
echo ""
echo "For detailed instructions, see README.md"
echo ""
print_status "Setup completed successfully!"
