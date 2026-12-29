<?php 
include 'db_connect.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$res = $conn->query("SELECT * FROM application where id=".$id);
$qry = $res ? $res->fetch_array() : null;

if (!$qry || empty($qry['resume_path'])) {
    http_response_code(404);
    die('Resume not found.');
}

$fname = basename($qry['resume_path']);
$file = __DIR__ . "/assets/resume/" . $fname;
if (!is_file($file)) {
    http_response_code(404);
    die('Resume file not found on server.');
}

$parts = explode('_', $fname);
unset($parts[0]);
$downloadName = implode('_', $parts);
if ($downloadName === '') {
    $downloadName = $fname;
}
$mime = function_exists('mime_content_type') ? (mime_content_type($file) ?: 'application/octet-stream') : 'application/octet-stream';
header("Content-Type: " . $mime);
header("Content-Length: " . filesize($file));
header("Content-Disposition: attachment; filename=\"" . $downloadName . "\"");

readfile($file);