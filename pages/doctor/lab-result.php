
<?php
// pages/doctor/lab-result.php
// PART B - TASK 5: Safely add a lab result to a doctor's visit.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$error = '';
$success = isset($_GET['saved']) && $_GET['saved'] === '1';

// Get visit ID.
$visitId = filter_input(INPUT_GET, 'visit', FILTER_VALIDATE_INT);

if (!$visitId && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $visitId = filter_input(INPUT_POST, 'visit_id', FILTER_VALIDATE_INT);
}

if (!$visitId || $visitId < 1) {
    http_response_code(400);
    exit('Invalid visit ID.');
}

// Find the logged-in doctor's ID.
$stmt = $pdo->prepare(
    'SELECT id FROM doctors WHERE user_id = ? LIMIT 1'
);
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

if (!$doctor) {
    http_response_code(403);
    exit('Doctor account not found.');
}

$doctorId = (int) $doctor['id'];

// Confirm that this visit belongs to this doctor's appointment.
$stmt = $pdo->prepare(
    "SELECT
        v.id,
        v.diagnosis,
        a.appointment_date,
        u.full_name AS patient_name
     FROM visits v
     INNER JOIN appointments a ON a.id = v.appointment_id
     INNER JOIN patients p ON p.id = a.patient_id
     INNER JOIN users u ON u.id = p.user_id
     WHERE v.id = ?
       AND a.doctor_id = ?
     LIMIT 1"
);

$stmt->execute([$visitId, $doctorId]);
$visit = $stmt->fetch();

if (!$visit) {
    http_response_code(404);
    exit('Visit not found or you do not have permission to access it.');
}

// Process the form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $testName = trim($_POST['test_name'] ?? '');
    $result = trim($_POST['result'] ?? '');

    if ($testName === '') {
        $error = 'Test name is required.';
    } elseif (strlen($testName) > 100) {
        $error = 'Test name must not exceed 100 characters.';
    } elseif (strlen($result) > 255) {
        $error = 'Result must not exceed 255 characters.';
    } else {
        $uploadedPath = null;
        $absoluteFilePath = null;

        try {
            // File upload is optional.
            if (
                isset($_FILES['lab_file']) &&
                $_FILES['lab_file']['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $file = $_FILES['lab_file'];

                // 1. Check upload status and who uploaded it.
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new RuntimeException(
                        'The file upload failed. Please try again.'
                    );
                }

                if (!is_uploaded_file($file['tmp_name'])) {
                    throw new RuntimeException(
                        'Invalid uploaded file.'
                    );
                }

                // 2. Check file size: maximum 5 MB.
                $maxSize = 5 * 1024 * 1024;

                if ($file['size'] <= 0 || $file['size'] > $maxSize) {
                    throw new RuntimeException(
                        'File must be smaller than 5 MB.'
                    );
                }

                // 3. Check the real MIME type.
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($file['tmp_name']);

                $allowedTypes = [
                    'application/pdf' => 'pdf',
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedTypes[$mimeType])) {
                    throw new RuntimeException(
                        'Only PDF, JPG, PNG and WEBP files are allowed.'
                    );
                }

                // 4. Generate a new random filename.
                $newFileName = bin2hex(random_bytes(16))
                    . '.' . $allowedTypes[$mimeType];

                // 5. Use the project's uploads folder.
                $uploadDirectory = __DIR__
                    . '/../../uploads/lab-results/';

                if (
                    !is_dir($uploadDirectory) &&
                    !mkdir($uploadDirectory, 0755, true)
                ) {
                    throw new RuntimeException(
                        'Could not create the upload folder.'
                    );
                }

                if (!is_writable($uploadDirectory)) {
                    throw new RuntimeException(
                        'The upload folder is not writable.'
                    );
                }

                $absoluteFilePath = $uploadDirectory . $newFileName;

                if (!move_uploaded_file(
                    $file['tmp_name'],
                    $absoluteFilePath
                )) {
                    throw new RuntimeException(
                        'Could not save the uploaded file.'
                    );
                }

                $uploadedPath = 'uploads/lab-results/' . $newFileName;
            }

            // Save the lab result in the database.
            $stmt = $pdo->prepare(
                'INSERT INTO lab_results
                 (visit_id, test_name, result, file_path)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $visitId,
                $testName,
                $result !== '' ? $result : null,
                $uploadedPath
            ]);

            redirect(
                BASE_URL . '/pages/doctor/lab-result.php?visit='
                . $visitId . '&saved=1'
            );
            exit;

        } catch (Throwable $exception) {
            // Remove uploaded file if database saving failed.
            if (
                $absoluteFilePath !== null &&
                is_file($absoluteFilePath)
            ) {
                unlink($absoluteFilePath);
            }

            $error = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Something went wrong while saving the lab result.';
        }
    }
}

$pageTitle = 'Add lab result';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>Add lab result</h1>
    <p>Record a laboratory test for this patient's visit.</p>
</div>

<div class="card">
    <h2>Patient details</h2>

    <p>
        <strong>Patient:</strong>
        <?= e($visit['patient_name']) ?>
    </p>

    <p>
        <strong>Visit date:</strong>
        <?= e($visit['appointment_date']) ?>
    </p>

    <p>
        <strong>Diagnosis:</strong>
        <?= e($visit['diagnosis']) ?>
    </p>
</div>

<?php if ($success): ?>
    <div class="alert alert-success">
        Lab result saved successfully.
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Laboratory test information</h2>

    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <input
            type="hidden"
            name="visit_id"
            value="<?= (int) $visitId ?>"
        >

        <label>
            Test name
            <input
                type="text"
                name="test_name"
                maxlength="100"
                value="<?= e($_POST['test_name'] ?? '') ?>"
                placeholder="Example: Blood Test"
                required
            >
        </label>

        <label>
            Result
            <input
                type="text"
                name="result"
                maxlength="255"
                value="<?= e($_POST['result'] ?? '') ?>"
                placeholder="Enter test result"
            >
        </label>

        <label>
            Upload PDF or photo (optional)
            <input
                type="file"
                name="lab_file"
                accept=".pdf,.jpg,.jpeg,.png,.webp"
            >
        </label>

        <p class="muted">
            Allowed files: PDF, JPG, PNG and WEBP.
            Maximum size: 5 MB.
        </p>

        <button type="submit" class="btn btn-primary">
            Save lab result
        </button>
    </form>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
