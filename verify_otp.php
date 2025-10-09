<?php
require_once 'includes/functions.php';

$error = '';
$success = '';

// Check if user is in temp session
if (!isset($_SESSION['temp_user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = sanitizeInput($_POST['otp']);
    
    if (empty($otp)) {
        $error = 'Please enter the verification code';
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Verify OTP
        $query = "SELECT * FROM LoginAuthorizations 
                  WHERE user_id = :user_id 
                  AND auth_code = :otp 
                  AND is_used = 0 
                  AND expires_at > NOW() 
                  ORDER BY generated_at DESC 
                  LIMIT 1";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $_SESSION['temp_user_id']);
        $stmt->bindParam(':otp', $otp);
        $stmt->execute();
        $auth = $stmt->fetch();
        
        if ($auth) {
            // Mark OTP as used
            $update_query = "UPDATE LoginAuthorizations SET is_used = 1 WHERE auth_id = :auth_id";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bindParam(':auth_id', $auth['auth_id']);
            $update_stmt->execute();
            
            // Set session variables
            $_SESSION['user_id'] = $_SESSION['temp_user_id'];
            $_SESSION['user_role'] = $_SESSION['temp_user_role'];
            $_SESSION['login_time'] = time();
            
            // Log successful login
            logActivity('USER_LOGIN', 'User logged in successfully');
            
            // Clear temp session
            unset($_SESSION['temp_user_id']);
            unset($_SESSION['temp_user_role']);
            
            // Redirect based on role
            if ($_SESSION['user_role'] === 'ADMIN') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: student/dashboard.php');
            }
            exit();
        } else {
            $error = 'Invalid or expired verification code';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Code - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gradient-to-br from-primary-50 to-primary-100 min-h-screen flex items-center justify-center">
    <div class="max-w-md w-full mx-4">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <!-- Logo and Title -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-primary-600 rounded-full mb-4">
                    <i class="fas fa-shield-alt text-white text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold text-gray-900">Verify Your Identity</h1>
                <p class="text-gray-600 mt-2">Enter the verification code sent to your email</p>
            </div>

            <!-- Error/Success Messages -->
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-2"></i>
                        <?php echo $error; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- OTP Form -->
            <form method="POST" class="space-y-6">
                <div>
                    <label for="otp" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-key mr-2"></i>Verification Code
                    </label>
                    <input type="text" 
                           id="otp" 
                           name="otp" 
                           required 
                           maxlength="6"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition duration-200 text-center text-2xl font-mono tracking-widest"
                           placeholder="000000"
                           autocomplete="off">
                </div>

                <button type="submit" 
                        class="w-full bg-primary-600 text-white py-3 px-4 rounded-lg hover:bg-primary-700 focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 transition duration-200 font-medium">
                    <i class="fas fa-check mr-2"></i>Verify Code
                </button>
            </form>

            <!-- Resend Code -->
            <div class="mt-6 text-center">
                <p class="text-sm text-gray-600">Didn't receive the code?</p>
                <button onclick="resendCode()" 
                        class="text-primary-600 hover:text-primary-700 text-sm font-medium mt-2">
                    Resend Code
                </button>
            </div>

            <!-- Back to Login -->
            <div class="mt-4 text-center">
                <a href="login.php" class="text-gray-600 hover:text-gray-700 text-sm">
                    <i class="fas fa-arrow-left mr-1"></i>Back to Login
                </a>
            </div>
        </div>
    </div>

    <script>
        // Auto-focus on OTP input
        document.getElementById('otp').focus();
        
        // Auto-format OTP input
        document.getElementById('otp').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        function resendCode() {
            if (confirm('Resend verification code?')) {
                // Make AJAX request to resend code
                $.ajax({
                    url: 'ajax/resend_otp.php',
                    method: 'POST',
                    data: { user_id: '<?php echo $_SESSION['temp_user_id']; ?>' },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            showNotification('Verification code resent successfully', 'success');
                        } else {
                            showNotification('Failed to resend code. Please try again.', 'error');
                        }
                    },
                    error: function() {
                        showNotification('Failed to resend code. Please try again.', 'error');
                    }
                });
            }
        }

        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${
                type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
            }`;
            notification.innerHTML = `
                <div class="flex items-center">
                    <i class="fas fa-${type === 'success' ? 'check' : 'times'}-circle mr-2"></i>
                    <span>${message}</span>
                </div>
            `;
            
            document.body.appendChild(notification);
            
            setTimeout(function() {
                notification.style.transition = 'opacity 0.5s ease-out';
                notification.style.opacity = '0';
                setTimeout(function() {
                    notification.remove();
                }, 500);
            }, 3000);
        }
    </script>
</body>
</html>
