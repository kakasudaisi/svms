<?php
// Application Configuration
define('APP_NAME', 'Student Vote Management System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/svms/');

// Security Configuration
define('JWT_SECRET', 'your-secret-key-here');
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);
define('OTP_EXPIRY_MINUTES', 10);
define('SESSION_TIMEOUT', 3600); // 1 hour

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');

// SMS Configuration
define('SMS_API_URL', 'https://www.sms.thepandoranetworks.com/API/send_sms/');
define('SMS_USERNAME', 'your-sms-username');
define('SMS_PASSWORD', 'your-sms-password');
define('SMS_SENDER', 'SVMS');

// File Upload Configuration
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Pagination
define('RECORDS_PER_PAGE', 10);

// Timezone
date_default_timezone_set('Africa/Kampala');

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
