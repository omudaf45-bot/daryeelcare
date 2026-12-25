
<?php
// pages/patient/download-lab-result.php
// PART B - TASK 5: Secure access to laboratory files.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

// Validate lab result ID.
$labId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$labId || $labId < 1) {
    http_response_code(400);
    exit('Invalid laboratory result ID.');
}

// Find the logged-in patient.
$stmt = $pdo->prepare(
    'SELECT id FROM patients WHERE user_id = ? LIMIT 1'
);
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

if (!$patientId) {
    http_response_code(403);
    exit('Patient account not found.');
}

// Confirm that this lab result belongs to this patient.
$stmt = $pdo->prepare("
    SELECT lr.file_path
    FROM lab_results lr
    INNER JOIN visits v ON v.id = lr.visit_id
    INNER JOIN appointments a ON a.id = v.appointment_id
    WHERE lr.id = ?
      AND a.patient_id = ?
    LIMIT 1
");

$stmt->execute([$labId, $patientId]);
$lab = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lab || empty($lab['file_path'])) {
    http_response_code(404);
    exit('Laboratory file not found.');
}

// Validate the stored file path.
$fileName = basename($lab['file_path']);

if (
    $lab['file_path'] !== 'uploads/lab-results/' . $fileName ||
    !preg_match(
        '/^[a-f0-9]{32}\.(pdf|jpg|jpeg|png|webp)$/i',
        $fileName
    )
) {
    http_response_code(404);
    exit('Invalid laboratory file.');
}

// Locate the file inside the project's upload directory.
$uploadDirectory = realpath(
    __DIR__ . '/../../uploads/lab-results'
);

if ($uploadDirectory === false) {
    http_response_code(404);
    exit('Upload directory not found.');
}

$filePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
$realFilePath = realpath($filePath);

if (
    $realFilePath === false ||
    dirname($realFilePath) !== $uploadDirectory ||
    !is_file($realFilePath) ||
    !is_readable($realFilePath)
) {
    http_response_code(404);
    exit('Laboratory file not found.');
}

// Verify the actual MIME type before displaying the file.
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($realFilePath);

$allowedTypes = [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/webp'
];

if (!in_array($mimeType, $allowedTypes, true)) {
    http_response_code(415);
    exit('Unsupported laboratory file type.');
}

// Send the file securely.
header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($realFilePath));
header('Content-Disposition: inline; filename="lab-result-' . $labId . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($realFilePath);
exit;
