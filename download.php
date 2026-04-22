<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("Location: index.php");
    exit();
}

// Check if file parameter exists
if (!isset($_GET['file'])) {
    die('No file specified');
}

$file = $_GET['file'];
$path = isset($_GET['path']) ? $_GET['path'] : '';

// Security checks
$path = str_replace('..', '', $path);
$file = str_replace('..', '', $file);
$path = trim($path, '/');

$backup_dir = "backup/";
$filepath = $backup_dir . ($path ? $path . '/' : '') . $file;

// Verify the file is within the backup directory
$realpath = realpath($filepath);
$backup_realpath = realpath($backup_dir);

if ($realpath === false || strpos($realpath, $backup_realpath) !== 0) {
    die('Invalid file path');
}

if (!file_exists($filepath)) {
    die('File not found');
}

// Get file extension
$ext = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));

// Set appropriate content type
$content_types = array(
    'sql' => 'application/sql',
    'zip' => 'application/zip',
    'gz'  => 'application/gzip',
    'txt' => 'text/plain',
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
);

$content_type = isset($content_types[$ext]) ? $content_types[$ext] : 'application/octet-stream';

// Set headers for download
header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Expires: 0');

// Read and output file
readfile($filepath);
exit();
?>