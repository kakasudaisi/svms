<?php
require_once 'includes/functions.php';

$page_title = 'Forgot Password';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_input = sanitizeInput($_POST['user_input']);
    
    if (empty($user_input)) {
        $error = 'Please enter your User ID or Email';
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if input is email or user_id
        $is_email = filter_var($user_input, FILTER_VALIDATE_EMAIL);
        
        if ($is_email) {
            // Search by email
            $email_query = "SELECT s.student_id, s.email, 'STUDENT' as user_role FROM Students s WHERE s.email = :email
                           UNION
                           SELECT st.staff_id, st.email, 'STAFF' as user_role FROM Staff st WHERE st.email = :email";
            $stmt = $conn->prepare($email_query);
            $stmt->bindParam(':email', $user_input);
            $stmt->execute();
            $email_result = $stmt->fetch();
            
            if ($email_result) {
                $user_id = $email_result['student_id'] ?? $email_result['staff_id'];
                $user_role = $email_result['user_role'];
                $user_email = $email_result['email'];
                
                // Get user from Users table
                $user_query = "SELECT * FROM Users WHERE user_id = :user_id AND is_active = 1";
                $user_stmt = $conn->prepare($user_query);
                $user_stmt->bindParam(':user_id', $user_id);
                $user_stmt->execute();
                $user = $user_stmt->fetch();
            } else {
                $user = null;
            }
        } else {
            // Search by user_id
            $query = "SELECT * FROM Users WHERE user_id = :user_id AND is_active = 1";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':user_id', $user_input);
            $stmt->execute();
            $user = $stmt->fetch();
            
            if ($user) {
                $user_id = $user['user_id'];
                $user_role = $user['user_role'];
                
                // Get user email
                $email_query = "SELECT email FROM " . ($user['user_role'] === 'STUDENT' ? 'Students' : 'Staff') . " WHERE " . ($user['user_role'] === 'STUDENT' ? 'student_id' : 'staff_id') . " = :user_id";
                $email_stmt = $conn->prepare($email_query);
                $email_stmt->bindParam(':user_id', $user_id);
                $email_stmt->execute();
                $email_result = $email_stmt->fetch();
                $user_email = $email_result ? $email_result['email'] : null;
            }
        }
        
        if ($user && $user_email) {
            // Generate password reset token
            $token = generateToken();
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Store reset token (you might want to create a password_resets table)
            // For now, we'll use the existing LoginAuthorizations table
            $query = "INSERT INTO LoginAuthorizations (user_id, auth_code, delivery_method, generated_at, expires_at) 
                      VALUES (:user_id, :token, 'EMAIL', :generated_at, :expires_at)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':token', $token);
            $stmt->bindParam(':generated_at', date('Y-m-d H:i:s'));
            $stmt->bindParam(':expires_at', $expires_at);
            
            if ($stmt->execute()) {
                // Send password reset email
                $subject = 'Password Reset Request - ' . APP_NAME;
                $reset_url = BASE_URL . 'reset_password.php?token=' . $token;
                $message = "
                <html>
                <body>
                    <h2>Password Reset Request</h2>
                    <p>You requested a password reset for your account.</p>
                    <p>Click the link below to reset your password:</p>
                    <p><a href='$reset_url' style='background-color: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Reset Password</a></p>
                    <p>This link will expire in 1 hour.</p>
                    <p>If you didn't request this reset, please ignore this email.</p>
                </body>
                </html>
                ";
                
                if (sendEmail($user_email, $subject, $message)) {
                    $success = 'Password reset instructions have been sent to your email address.';
                    logActivity('PASSWORD_RESET_REQUESTED', "Password reset requested for user $user_id");
                } else {
                    $error = 'Failed to send password reset email. Please try again.';
                }
            } else {
                $error = 'Failed to generate reset token. Please try again.';
            }
        } else {
            $error = 'User ID or Email not found or account is inactive.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/theme.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        
        .login-container {
            min-height: 100vh;
            display: flex;
            background: #f8fafc;
        }
        
        .left-panel {
            flex: 1;
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 50%, #60a5fa 100%);
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px;
        }
        
        .floating-spheres {
            position: absolute;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }
        
        .sphere {
            position: absolute;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 20s ease-in-out infinite;
        }
        
        .sphere:nth-child(1) {
            width: 200px;
            height: 200px;
            bottom: -50px;
            left: -50px;
            animation-delay: 0s;
        }
        
        .sphere:nth-child(2) {
            width: 150px;
            height: 150px;
            top: 20%;
            right: -30px;
            animation-delay: 5s;
        }
        
        .sphere:nth-child(3) {
            width: 100px;
            height: 100px;
            top: 60%;
            left: 10%;
            animation-delay: 10s;
        }
        
        .sphere:nth-child(4) {
            width: 80px;
            height: 80px;
            top: 10%;
            left: 20%;
            animation-delay: 15s;
        }
        
        @keyframes float {
            0%, 100% { 
                transform: translateY(0px) rotate(0deg); 
                opacity: 0.3;
            }
            50% { 
                transform: translateY(-30px) rotate(180deg); 
                opacity: 0.1;
            }
        }
        
        .welcome-content {
            position: relative;
            z-index: 10;
            text-align: center;
            color: white;
        }
        
        .welcome-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
            color: white;
        }
        
        .welcome-subtitle {
            font-size: 1.5rem;
            font-weight: 500;
            margin-bottom: 2rem;
            color: white;
            opacity: 0.9;
        }
        
        .welcome-description {
            font-size: 1.1rem;
            line-height: 1.6;
            color: white;
            opacity: 0.8;
            max-width: 400px;
        }
        
        .right-panel {
            flex: 1;
            background: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px;
        }
        
        .login-form-container {
            width: 100%;
            max-width: 400px;
        }
        
        .form-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        
        .form-subtitle {
            color: #6b7280;
            margin-bottom: 2rem;
            font-size: 1rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            font-weight: 500;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .input-with-icon {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
            font-size: 1rem;
        }
        
        .input-with-icon .form-input {
            padding-left: 40px;
        }
        
        .login-btn {
            width: 100%;
            background: #3b82f6;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }
        
        .login-btn:hover {
            background: #2563eb;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .login-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .back-link {
            text-align: center;
            color: #6b7280;
            font-size: 0.9rem;
        }
        
        .back-link a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        .error-message {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        
        .success-message {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #16a34a;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        
        .loading-spinner {
            display: none;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }
            
            .left-panel {
                padding: 40px 20px;
                min-height: 40vh;
            }
            
            .right-panel {
                padding: 40px 20px;
            }
            
            .welcome-title {
                font-size: 2.5rem;
            }
            
            .welcome-subtitle {
                font-size: 1.2rem;
            }
            
            .sphere {
                display: none;
            }
        }
        
        @media (max-width: 480px) {
            .left-panel {
                padding: 30px 15px;
            }
            
            .right-panel {
                padding: 30px 15px;
            }
            
            .welcome-title {
                font-size: 2rem;
            }
            
            .form-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Left Panel - Welcome Section -->
        <div class="left-panel">
            <!-- Floating Spheres -->
            <div class="floating-spheres">
                <div class="sphere"></div>
                <div class="sphere"></div>
                <div class="sphere"></div>
                <div class="sphere"></div>
            </div>
            
            <!-- Welcome Content -->
            <div class="welcome-content">
                <h1 class="welcome-title">RESET</h1>
                <h2 class="welcome-subtitle">Password Recovery</h2>
                <p class="welcome-description">
                    Don't worry, it happens to the best of us. Enter your User ID or Email and we'll send you instructions to reset your password securely.
                </p>
            </div>
        </div>
        
        <!-- Right Panel - Forgot Password Form -->
        <div class="right-panel">
            <div class="login-form-container">
                <h2 class="form-title">Forgot Password</h2>
                <p class="form-subtitle">Enter your User ID or Email to receive password reset instructions</p>

                <!-- Error/Success Messages -->
                <?php if ($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <!-- Forgot Password Form -->
                <form method="POST" id="forgotPasswordForm">
                    <div class="form-group">
                        <label for="user_input" class="form-label">User ID or Email</label>
                        <div class="input-with-icon">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" 
                                   id="user_input" 
                                   name="user_input" 
                                   required 
                                   class="form-input"
                                   placeholder="Enter your Student ID, Staff ID, or Email"
                                   value="<?php echo isset($_POST['user_input']) ? htmlspecialchars($_POST['user_input']) : ''; ?>"
                                   autocomplete="username">
                        </div>
                    </div>

                    <button type="submit" id="resetBtn" class="login-btn">
                        <span id="resetText">
                            <i class="fas fa-paper-plane mr-2"></i>Send Reset Instructions
                        </span>
                        <i id="resetSpinner" class="loading-spinner fas fa-spinner mr-2"></i>
                    </button>
                </form>

                <div class="back-link">
                    <a href="login.php">
                        <i class="fas fa-arrow-left mr-1"></i>Back to Login
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Form submission with loading state
        document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
            const resetBtn = document.getElementById('resetBtn');
            const resetText = document.getElementById('resetText');
            const resetSpinner = document.getElementById('resetSpinner');
            
            // Show loading state
            resetBtn.disabled = true;
            resetText.style.display = 'none';
            resetSpinner.style.display = 'inline-block';
            
            // Add loading class to button
            resetBtn.classList.add('opacity-75', 'cursor-not-allowed');
        });

        // Auto-focus on first input
        document.addEventListener('DOMContentLoaded', function() {
            const firstInput = document.getElementById('user_input');
            if (firstInput) {
                setTimeout(() => {
                    firstInput.focus();
                }, 500);
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
                const form = document.getElementById('forgotPasswordForm');
                if (form) {
                    form.submit();
                }
            }
        });
    </script>
</body>
</html>
