<?php
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$election_id = intval($_POST['election_id']);
$voter_id = sanitizeInput($_POST['voter_id']);

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Generate new OTP
    $otp = generateOTP();
    $expires_at = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRY_MINUTES . ' minutes'));
    
    // Store new OTP
    $query = "INSERT INTO VoteAuthorizations (election_id, voter_id, auth_code, delivery_method, generated_at, expires_at) 
              VALUES (:election_id, :voter_id, :otp, 'EMAIL_OTP', :generated_at, :expires_at)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':election_id', $election_id);
    $stmt->bindParam(':voter_id', $voter_id);
    $stmt->bindParam(':otp', $otp);
    $stmt->bindParam(':generated_at', date('Y-m-d H:i:s'));
    $stmt->bindParam(':expires_at', $expires_at);
    
    if ($stmt->execute()) {
        // Get voter email
        $email_query = "SELECT email FROM Students WHERE student_id = :voter_id";
        $email_stmt = $conn->prepare($email_query);
        $email_stmt->bindParam(':voter_id', $voter_id);
        $email_stmt->execute();
        $voter_email = $email_stmt->fetch()['email'];
        
        // Send OTP email
        $subject = 'Vote Verification Code - ' . APP_NAME;
        $message = "
        <html>
        <body>
            <h2>Vote Verification Code</h2>
            <p>Your verification code for voting is: <strong style='font-size: 24px; color: #3b82f6;'>{$otp}</strong></p>
            <p>This code will expire in " . OTP_EXPIRY_MINUTES . " minutes.</p>
            <p>If you didn't request this code, please ignore this email.</p>
        </body>
        </html>
        ";
        
        if (sendEmail($voter_email, $subject, $message)) {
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
