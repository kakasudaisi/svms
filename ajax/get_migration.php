<?php
require_once '../includes/functions.php';
requireRole('ADMIN');

$filename = $_GET['file'] ?? '';

if (empty($filename)) {
    http_response_code(400);
    echo 'Filename is required';
    exit();
}

// Security check - only allow .sql files
if (pathinfo($filename, PATHINFO_EXTENSION) !== 'sql') {
    http_response_code(400);
    echo 'Invalid file type';
    exit();
}

$filepath = '../database/migrations/' . $filename;

if (!file_exists($filepath)) {
    http_response_code(404);
    echo 'Migration file not found';
    exit();
}

// Read and return the migration content
$content = file_get_contents($filepath);
echo $content;
?>
