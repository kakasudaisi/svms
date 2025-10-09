<?php
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

if (!isset($_SESSION['temp_user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Session expired']);
    exit();
}

$user_id = $_SESSION['temp_user_id'];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Generate new OTP
    $otp = generateOTP();
    $expires_at = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));
    
    // Store new OTP
    $query = "INSERT INTO LoginAuthorizations (user_id, auth_code, delivery_method, generated_at, expires_at) 
              VALUES (:user_id, :otp, 'EMAIL', :generated_at, :expires_at)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':otp', $otp);
    $stmt->bindParam(':generated_at', date('Y-m-d H:i:s'));
    $stmt->bindParam(':expires_at', $expires_at);
    
    if ($stmt->execute()) {
        // Get user email
        $email_query = "SELECT email FROM " . ($_SESSION['temp_user_role'] === 'STUDENT' ? 'Students' : 'Staff') . " WHERE " . ($_SESSION['temp_user_role'] === 'STUDENT' ? 'student_id' : 'staff_id') . " = :user_id";
        $email_stmt = $conn->prepare($email_query);
        $email_stmt->bindParam(':user_id', $user_id);
        $email_stmt->execute();
        $user_email = $email_stmt->fetch()['email'];
        
        // Send OTP email
        $subject = 'New Login Verification Code - ' . APP_NAME;
        $message = "
        <html>
        <body>
            <h2>New Verification Code</h2>
            <p>Your new verification code is: <strong style='font-size: 24px; color: #3b82f6;'>{$otp}</strong></p>
            <p>This code will expire in " . OTP_EXPIRY_MINUTES . " minutes.</p>
            <p>If you didn't request this code, please ignore this email.</p>
        </body>
        </html>
        ";
        
        if (sendEmail($user_email, $subject, $message)) {
            echo json_encode(['success' => true, 'message' => 'Verification code resent successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to send email']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to generate new code']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>
