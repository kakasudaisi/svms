<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

header('Content-Type: application/json');

$campus_id = $_GET['id'] ?? '';

if (empty($campus_id)) {
    echo json_encode(['success' => false, 'message' => 'Campus ID is required']);
    exit();
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $query = "SELECT c.*, 
             CONCAT(s.first_name, ' ', s.last_name) as created_by_name,
             CONCAT(s2.first_name, ' ', s2.last_name) as updated_by_name,
             CONCAT(s3.first_name, ' ', s3.last_name) as deleted_by_name
             FROM Campuses c
             LEFT JOIN Staff s ON c.created_by = s.staff_id
             LEFT JOIN Staff s2 ON c.updated_by = s2.staff_id
             LEFT JOIN Staff s3 ON c.deleted_by = s3.staff_id
             WHERE c.campus_id = :campus_id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':campus_id', $campus_id);
    $stmt->execute();
    $campus = $stmt->fetch();
    
    if (!$campus) {
        echo json_encode(['success' => false, 'message' => 'Campus not found']);
        exit();
    }
    
    echo json_encode(['success' => true, 'campus' => $campus]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
