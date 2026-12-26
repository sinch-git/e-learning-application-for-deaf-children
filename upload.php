<?php
// upload.php – central file upload handler for lessons and assignments
// Usage: send a POST request with field 'file' and additional 'type' (lesson|assignment) and optional 'subtype' (video|image|subtitle|response)
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/auth/session.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Define base directories (ensure they exist and are writable)
$baseDir = __DIR__ . '/uploads';
$lessonDir = $baseDir . '/lessons';
$assignDir = $baseDir . '/assignments';
foreach ([$baseDir, $lessonDir, $assignDir] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit();
}

$type = $_POST['type'] ?? '';
$subtype = $_POST['subtype'] ?? '';

$allowed = [];
$maxSize = 100 * 1024 * 1024; // 100 MB

switch ($type) {
    case 'lesson':
        if ($subtype === 'video') {
            $allowed = ['video/mp4', 'video/webm', 'video/ogg'];
        } elseif ($subtype === 'image') {
            $allowed = ['image/jpeg', 'image/png', 'image/gif'];
        } elseif ($subtype === 'subtitle') {
            $allowed = ['text/vtt', 'application/x-subrip'];
        }
        $targetDir = $lessonDir;
        break;
    case 'assignment':
        // video response or file upload – allow broader types
        $allowed = ['video/mp4', 'video/webm', 'video/ogg', 'image/jpeg', 'image/png', 'application/pdf'];
        $targetDir = $assignDir;
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown upload type']);
        exit();
}

$file = $_FILES['file'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(500);
    echo json_encode(['error' => 'Upload error code ' . $file['error']]);
    exit();
}

if ($file['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['error' => 'File exceeds maximum size of 100MB']);
    exit();
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
if (!in_array($mime, $allowed)) {
    http_response_code(400);
    echo json_encode(['error' => 'Unsupported file type: ' . $mime]);
    exit();
}

$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$uniqName = uniqid() . '.' . $ext;
$destPath = $targetDir . '/' . $uniqName;
if (!move_uploaded_file($file['tmp_name'], $destPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to move uploaded file']);
    exit();
}

// Return relative path for storage in DB
$relative = 'uploads/' . ($type === 'lesson' ? 'lessons' : 'assignments') . '/' . $uniqName;
header('Content-Type: application/json');
echo json_encode(['path' => $relative]);
?>
