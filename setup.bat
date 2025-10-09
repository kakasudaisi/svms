@echo off
REM SVMS Setup Script for Windows
REM This script automates the setup process for the Student Vote Management System

echo ==========================================
echo SVMS - Student Vote Management System
echo Automated Setup Script for Windows
echo ==========================================
echo.

REM Check if running as administrator
net session >nul 2>&1
if %errorLevel% == 0 (
    echo [WARNING] Running as administrator. This is not recommended for security reasons.
    pause
)

REM Check system requirements
echo Checking System Requirements...

REM Check if PHP is available
php --version >nul 2>&1
if %errorLevel% == 0 (
    echo [INFO] PHP is available
    php --version
) else (
    echo [ERROR] PHP is not installed or not in PATH
    echo Please install PHP and add it to your PATH
    pause
    exit /b 1
)

REM Check if MySQL is available
mysql --version >nul 2>&1
if %errorLevel% == 0 (
    echo [INFO] MySQL is available
) else (
    echo [ERROR] MySQL is not installed or not in PATH
    echo Please install MySQL and add it to your PATH
    pause
    exit /b 1
)

REM Check if Composer is available
composer --version >nul 2>&1
if %errorLevel% == 0 (
    echo [INFO] Composer is available
) else (
    echo [WARNING] Composer is not installed. Please install Composer from https://getcomposer.org/
    echo You can continue without Composer, but some features may not work properly.
    pause
)

REM Create necessary directories
echo.
echo Creating Directory Structure...

if not exist "uploads" mkdir uploads
if not exist "uploads\profiles" mkdir uploads\profiles
if not exist "uploads\documents" mkdir uploads\documents
if not exist "logs" mkdir logs
if not exist "config" mkdir config
if not exist "assets\images" mkdir assets\images
if not exist "vendor" mkdir vendor

echo [INFO] Directory structure created

REM Set file permissions (Windows doesn't need chmod, but we'll create the structure)
echo.
echo Setting up file structure...

REM Create .env file if it doesn't exist
if not exist ".env" (
    echo # SVMS Environment Configuration > .env
    echo APP_NAME="Student Vote Management System" >> .env
    echo APP_VERSION="1.0.0" >> .env
    echo APP_DEBUG=false >> .env
    echo APP_URL="http://localhost/svms" >> .env
    echo. >> .env
    echo # Database Configuration >> .env
    echo DB_HOST=localhost >> .env
    echo DB_NAME=svms >> .env
    echo DB_USER=root >> .env
    echo DB_PASS= >> .env
    echo. >> .env
    echo # Security >> .env
    echo JWT_SECRET=your-secret-key-here >> .env
    echo SESSION_TIMEOUT=3600 >> .env
    echo. >> .env
    echo # Email Configuration >> .env
    echo SMTP_HOST=smtp.gmail.com >> .env
    echo SMTP_PORT=587 >> .env
    echo SMTP_USERNAME= >> .env
    echo SMTP_PASSWORD= >> .env
    echo. >> .env
    echo # SMS Configuration >> .env
    echo SMS_API_URL=https://www.sms.thepandoranetworks.com/API/send_sms/ >> .env
    echo SMS_USERNAME= >> .env
    echo SMS_PASSWORD= >> .env
    echo SMS_SENDER=SVMS >> .env
    echo. >> .env
    echo # File Upload >> .env
    echo MAX_FILE_SIZE=5242880 >> .env
    echo UPLOAD_PATH=uploads/ >> .env
    echo. >> .env
    echo # Timezone >> .env
    echo TIMEZONE=Africa/Kampala >> .env
    echo [INFO] Created .env file
) else (
    echo [INFO] .env file already exists
)

REM Create logs directory and error log file
if not exist "logs\php_errors.log" (
    echo. > logs\php_errors.log
    echo [INFO] Created error log file
)

REM Create default avatar if it doesn't exist
if not exist "assets\images\default-avatar.png" (
    echo data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgdmlld0JveD0iMCAwIDEwMCAxMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxjaXJjbGUgY3g9IjUwIiBjeT0iMzUiIHI9IjE1IiBmaWxsPSIjOUI4M0Y2Ii8+CjxwYXRoIGQ9Ik0yMCA4MEMyMCA2NS42NDA2IDMxLjY0MDYgNTQgNDYgNTRINDRDNTguMzU5NCA1NCA3MCA2NS42NDA2IDcwIDgwVjEwMEgyMFY4MFoiIGZpbGw9IiM5QjgzRjYiLz4KPC9zdmc+ > assets\images\default-avatar.png
    echo [INFO] Created default avatar
)

REM Install PHP dependencies if Composer is available
if exist "composer.json" (
    composer --version >nul 2>&1
    if %errorLevel% == 0 (
        echo.
        echo Installing PHP Dependencies...
        composer install --no-dev --optimize-autoloader
        if %errorLevel% == 0 (
            echo [INFO] PHP dependencies installed successfully
        ) else (
            echo [WARNING] Failed to install PHP dependencies
        )
    ) else (
        echo [WARNING] Composer not available, skipping dependency installation
    )
) else (
    echo [WARNING] composer.json not found, skipping dependency installation
)

REM Database setup instructions
echo.
echo ==========================================
echo Database Setup Instructions
echo ==========================================
echo.
echo To complete the setup, you need to:
echo 1. Create a MySQL database named 'svms'
echo 2. Import the database schema from database\schema.sql
echo 3. Run the web installer at: http://localhost/svms/install.php
echo.
echo Or run these MySQL commands:
echo CREATE DATABASE svms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
echo USE svms;
echo SOURCE database\schema.sql;
echo.

REM Security recommendations
echo ==========================================
echo Security Recommendations
echo ==========================================
echo.
echo 1. Change default passwords after installation
echo 2. Configure SSL/HTTPS for production use
echo 3. Set up proper file permissions
echo 4. Configure firewall rules
echo 5. Regular security updates
echo 6. Backup database regularly
echo.

REM Final status
echo ==========================================
echo Setup Complete!
echo ==========================================
echo.
echo [INFO] SVMS has been set up successfully!
echo.
echo Next steps:
echo 1. Start your web server (XAMPP, WAMP, etc.)
echo 2. Create a MySQL database named 'svms'
echo 3. Import the database schema from database\schema.sql
echo 4. Run the web installer: http://localhost/svms/install.php
echo 5. Configure email and SMS settings in the admin panel
echo 6. Add your organizational structure and student data
echo.
echo For detailed instructions, see README.md
echo.
echo [INFO] Setup completed successfully!
echo.
pause
