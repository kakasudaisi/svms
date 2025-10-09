<?php
require_once 'includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = sanitizeInput($_POST['user_id']);
    $password = $_POST['password'];
    
    if (empty($user_id) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        $db = new Database();
        $conn = $db->getConnection();
        
        // Check if user exists and is active
        $query = "SELECT * FROM Users WHERE user_id = :user_id AND is_active = 1";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $user = $stmt->fetch();
        
        if ($user && verifyPassword($password, $user['password_hash'])) {
            // Generate OTP
            $otp = generateOTP();
            $expires_at = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));
            
            // Store OTP
            $query = "INSERT INTO LoginAuthorizations (user_id, auth_code, delivery_method, generated_at, expires_at) 
                      VALUES (:user_id, :otp, 'EMAIL', :generated_at, :expires_at)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':otp', $otp);
            $stmt->bindParam(':generated_at', date('Y-m-d H:i:s'));
            $stmt->bindParam(':expires_at', $expires_at);
            
            if ($stmt->execute()) {
                // Get user email
                $email_query = "SELECT email FROM " . ($user['user_role'] === 'STUDENT' ? 'Students' : 'Staff') . " WHERE " . ($user['user_role'] === 'STUDENT' ? 'student_id' : 'staff_id') . " = :user_id";
                $email_stmt = $conn->prepare($email_query);
                $email_stmt->bindParam(':user_id', $user_id);
                $email_stmt->execute();
                $user_email = $email_stmt->fetch()['email'];
                
                // Send OTP email
                $subject = 'Login Verification Code - ' . APP_NAME;
                $message = "
                <html>
                <body>
                    <h2>Login Verification</h2>
                    <p>Your verification code is: <strong style='font-size: 24px; color: #3b82f6;'>{$otp}</strong></p>
                    <p>This code will expire in " . OTP_EXPIRY_MINUTES . " minutes.</p>
                    <p>If you didn't request this code, please ignore this email.</p>
                </body>
                </html>
                ";
                
                if (sendEmail($user_email, $subject, $message)) {
                    $_SESSION['temp_user_id'] = $user_id;
                    $_SESSION['temp_user_role'] = $user['user_role'];
                    header('Location: verify_otp.php');
                    exit();
                } else {
                    $error = 'Failed to send verification code. Please try again.';
                }
            } else {
                $error = 'Failed to generate verification code. Please try again.';
            }
        } else {
            $error = 'Invalid credentials';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        }
        
        .welcome-subtitle {
            font-size: 1.5rem;
            font-weight: 500;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .welcome-description {
            font-size: 1.1rem;
            line-height: 1.6;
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
        
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .remember-me input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #3b82f6;
        }
        
        .forgot-password {
            color: #3b82f6;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .forgot-password:hover {
            text-decoration: underline;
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
        
        .secondary-btn {
            width: 100%;
            background: white;
            color: #6b7280;
            border: 1px solid #d1d5db;
            padding: 14px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }
        
        .secondary-btn:hover {
            border-color: #9ca3af;
            color: #374151;
        }
        
        .signup-link {
            text-align: center;
            color: #6b7280;
            font-size: 0.9rem;
        }
        
        .signup-link a {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 500;
        }
        
        .signup-link a:hover {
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
                <h1 class="welcome-title">WELCOME</h1>
                <h2 class="welcome-subtitle"><?php echo APP_NAME; ?></h2>
                <p class="welcome-description">
                    Your comprehensive student vote management system. Secure, reliable, and designed for modern educational institutions.
                </p>
            </div>
        </div>
        
        <!-- Right Panel - Login Form -->
        <div class="right-panel">
            <div class="login-form-container">
                <h2 class="form-title">Sign in</h2>
                <p class="form-subtitle">Access your account to manage elections and voting</p>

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

                <!-- Login Form -->
                <form method="POST" id="loginForm">
                    <div class="form-group">
                        <label for="user_id" class="form-label">User ID</label>
                        <div class="input-with-icon">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" 
                                   id="user_id" 
                                   name="user_id" 
                                   required 
                                   class="form-input"
                                   placeholder="Enter your Student ID or Staff ID"
                                   value="<?php echo isset($_POST['user_id']) ? htmlspecialchars($_POST['user_id']) : ''; ?>"
                                   autocomplete="username">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-with-icon">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   required 
                                   class="form-input"
                                   placeholder="Enter your password"
                                   autocomplete="current-password">
                            <button type="button" 
                                    onclick="togglePassword()" 
                                    class="password-toggle">
                                <span id="passwordToggleText">Show</span>
                            </button>
                        </div>
                    </div>

                    <div class="form-options">
                        <div class="remember-me">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Remember me</label>
                        </div>
                        <a href="forgot_password.php" class="forgot-password">Forgot password?</a>
                    </div>

                    <button type="submit" id="loginBtn" class="login-btn">
                        <span id="loginText">Sign in</span>
                        <i id="loginSpinner" class="loading-spinner fas fa-spinner"></i>
                    </button>
                </form>

                <div class="signup-link">
                    Don't have an account? <a href="#">Contact Administrator</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Password toggle functionality
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleText = document.getElementById('passwordToggleText');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleText.textContent = 'Hide';
            } else {
                passwordInput.type = 'password';
                toggleText.textContent = 'Show';
            }
        }

        // Form submission with loading state
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const loginBtn = document.getElementById('loginBtn');
            const loginText = document.getElementById('loginText');
            const loginSpinner = document.getElementById('loginSpinner');
            
            // Show loading state
            loginBtn.disabled = true;
            loginText.style.display = 'none';
            loginSpinner.style.display = 'inline-block';
            
            // Add loading class to button
            loginBtn.classList.add('opacity-75', 'cursor-not-allowed');
        });

        // Auto-focus on first input
        document.addEventListener('DOMContentLoaded', function() {
            const firstInput = document.getElementById('user_id');
            if (firstInput) {
                setTimeout(() => {
                    firstInput.focus();
                }, 500);
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
                const form = document.getElementById('loginForm');
                if (form) {
                    form.submit();
                }
            }
        });
    </script>
</body>
</html>
