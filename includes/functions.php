<?php
require_once 'config/config.php';
require_once 'config/database.php';

// Utility Functions
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function generateOTP($length = 6) {
    return str_pad(rand(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_HASH_ALGO);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function requireRole($requiredRole) {
    requireLogin();
    if ($_SESSION['user_role'] !== $requiredRole) {
        header('Location: unauthorized.php');
        exit();
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $user_id = $_SESSION['user_id'];
    $user_role = $_SESSION['user_role'];
    
    if ($user_role === 'STUDENT') {
        $query = "SELECT s.*, u.user_role, u.is_active 
                  FROM Students s 
                  JOIN Users u ON s.student_id = u.user_id 
                  WHERE s.student_id = :user_id";
    } else {
        $query = "SELECT st.*, u.user_role, u.is_active 
                  FROM Staff st 
                  JOIN Users u ON st.staff_id = u.user_id 
                  WHERE st.staff_id = :user_id";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    return $stmt->fetch();
}

function sendEmail($to, $subject, $message, $isHTML = true) {
    require_once 'vendor/autoload.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        
        $mail->setFrom(SMTP_USERNAME, APP_NAME);
        $mail->addAddress($to);
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body = $message;
        
        return $mail->send();
    } catch (Exception $e) {
        error_log("Email error: " . $mail->ErrorInfo);
        return false;
    }
}

function sendSMS($number, $message) {
    $url = SMS_API_URL . "?" . http_build_query([
        'number' => $number,
        'message' => $message,
        'username' => SMS_USERNAME,
        'password' => SMS_PASSWORD,
        'sender' => SMS_SENDER,
        'message_type' => 'non_customised',
        'message_category' => 'bulk'
    ]);
    
    $response = file_get_contents($url);
    $result = json_decode($response, true);
    
    return $result['success'] ?? false;
}

function logActivity($action, $details = '') {
    $db = new Database();
    $conn = $db->getConnection();
    
    $user_id = $_SESSION['user_id'] ?? null;
    $timestamp = date('Y-m-d H:i:s');
    
    $query = "INSERT INTO AuditLog (log_timestamp, user_id, action_type, details) 
              VALUES (:timestamp, :user_id, :action, :details)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':timestamp', $timestamp);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':action', $action);
    $stmt->bindParam(':details', $details);
    
    return $stmt->execute();
}

function formatDate($date, $format = 'Y-m-d H:i:s') {
    return date($format, strtotime($date));
}

function getElectionStatus($start_time, $end_time) {
    $now = date('Y-m-d H:i:s');
    
    if ($now < $start_time) {
        return 'PENDING';
    } elseif ($now >= $start_time && $now <= $end_time) {
        return 'ACTIVE';
    } else {
        return 'CLOSED';
    }
}

function checkEligibility($student_id, $election_id) {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Get election details
    $query = "SELECT * FROM Elections WHERE election_id = :election_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':election_id', $election_id);
    $stmt->execute();
    $election = $stmt->fetch();
    
    if (!$election) {
        return false;
    }
    
    // Get student details
    $query = "SELECT * FROM Students WHERE student_id = :student_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->execute();
    $student = $stmt->fetch();
    
    if (!$student || !$student['is_active_voter'] || $student['enrollment_status'] !== 'Active') {
        return false;
    }
    
    // Check scope eligibility
    $scope_type = $election['scope_type'];
    $scope_id = $election['scope_id'];
    
    switch ($scope_type) {
        case 'CAMPUS':
            return $student['campus_id'] == $scope_id;
        case 'FACULTY':
            return $student['faculty_id'] == $scope_id;
        case 'DEPARTMENT':
            return $student['dept_id'] == $scope_id;
        case 'COURSE':
            return $student['current_course_id'] == $scope_id;
        case 'INTAKE':
            return $student['intake_id'] == $scope_id;
        case 'YEAR':
            return $student['current_year_level'] == $scope_id;
        case 'INSTITUTION_WIDE':
            return true;
        default:
            return false;
    }
}

function hasVoted($student_id, $election_id) {
    $db = new Database();
    $conn = $db->getConnection();
    
    $query = "SELECT COUNT(*) as count FROM Votes 
              WHERE voter_id = :student_id AND election_id = :election_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':student_id', $student_id);
    $stmt->bindParam(':election_id', $election_id);
    $stmt->execute();
    
    $result = $stmt->fetch();
    return $result['count'] > 0;
}

function getElectionResults($election_id) {
    $db = new Database();
    $conn = $db->getConnection();
    
    $query = "SELECT c.candidate_id, s.first_name, s.last_name, s.profile_picture_path,
                     COUNT(v.vote_id) as vote_count
              FROM Candidates c
              JOIN Students s ON c.student_id = s.student_id
              LEFT JOIN Votes v ON c.candidate_id = v.candidate_id
              WHERE c.election_id = :election_id AND c.is_approved = 1
              GROUP BY c.candidate_id, s.first_name, s.last_name, s.profile_picture_path
              ORDER BY vote_count DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':election_id', $election_id);
    $stmt->execute();
    
    return $stmt->fetchAll();
}
?>
