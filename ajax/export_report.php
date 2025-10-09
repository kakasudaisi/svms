<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$election_id = $_GET['election_id'] ?? null;
$report_type = $_GET['type'] ?? 'overview';

$db = new Database();
$conn = $db->getConnection();

// Set headers for file download
$filename = "report_" . $report_type . "_" . date('Y-m-d_H-i-s') . ".csv";
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

switch ($report_type) {
    case 'results':
        $query = "SELECT s.first_name, s.last_name, s.email, s.general_cgpa,
                         COUNT(v.vote_id) as vote_count
                  FROM Candidates c
                  JOIN Students s ON c.student_id = s.student_id
                  LEFT JOIN Votes v ON c.candidate_id = v.candidate_id
                  WHERE c.election_id = :election_id AND c.is_approved = 1
                  GROUP BY c.candidate_id, s.first_name, s.last_name, s.email, s.general_cgpa
                  ORDER BY vote_count DESC";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':election_id', $election_id);
        $stmt->execute();
        $data = $stmt->fetchAll();
        
        // Write headers
        fputcsv($output, ['First Name', 'Last Name', 'Email', 'CGPA', 'Vote Count']);
        
        // Write data
        foreach ($data as $row) {
            fputcsv($output, [
                $row['first_name'],
                $row['last_name'],
                $row['email'],
                $row['general_cgpa'],
                $row['vote_count']
            ]);
        }
        break;
        
    case 'voters':
        $query = "SELECT s.first_name, s.last_name, s.email, s.general_cgpa,
                         CASE WHEN v.vote_id IS NOT NULL THEN 'Voted' ELSE 'Not Voted' END as vote_status,
                         v.vote_timestamp
                  FROM Students s
                  LEFT JOIN Votes v ON s.student_id = v.voter_id AND v.election_id = :election_id
                  WHERE s.is_active_voter = 1
                  ORDER BY s.first_name";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':election_id', $election_id);
        $stmt->execute();
        $data = $stmt->fetchAll();
        
        // Write headers
        fputcsv($output, ['First Name', 'Last Name', 'Email', 'CGPA', 'Vote Status', 'Vote Time']);
        
        // Write data
        foreach ($data as $row) {
            fputcsv($output, [
                $row['first_name'],
                $row['last_name'],
                $row['email'],
                $row['general_cgpa'],
                $row['vote_status'],
                $row['vote_timestamp'] ? formatDate($row['vote_timestamp'], 'Y-m-d H:i:s') : ''
            ]);
        }
        break;
        
    case 'audit':
        $query = "SELECT al.log_timestamp, al.action_type, al.details,
                         CASE 
                             WHEN al.user_id LIKE 'ST%' THEN CONCAT(s.first_name, ' ', s.last_name)
                             ELSE CONCAT(st.first_name, ' ', st.last_name)
                         END as user_name
                  FROM AuditLog al
                  LEFT JOIN Students s ON al.user_id = s.student_id
                  LEFT JOIN Staff st ON al.user_id = st.staff_id
                  WHERE al.action_type LIKE '%ELECTION%' OR al.action_type LIKE '%VOTE%'
                  ORDER BY al.log_timestamp DESC";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $data = $stmt->fetchAll();
        
        // Write headers
        fputcsv($output, ['Timestamp', 'Action', 'User', 'Details']);
        
        // Write data
        foreach ($data as $row) {
            fputcsv($output, [
                formatDate($row['log_timestamp'], 'Y-m-d H:i:s'),
                $row['action_type'],
                $row['user_name'] ?: 'System',
                $row['details']
            ]);
        }
        break;
}

fclose($output);
?>
