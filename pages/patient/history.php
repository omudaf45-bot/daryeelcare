
<?php
// pages/patient/history.php — PART B · TASK 2
// READ: patient's past visits and lab results.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

// Find the logged-in patient's ID.
$stmt = $pdo->prepare(
    'SELECT id FROM patients WHERE user_id = ? LIMIT 1'
);
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

if (!$patientId) {
    http_response_code(403);
    exit('Patient account was not found.');
}

// Get this patient's visits.
$stmt = $pdo->prepare("
    SELECT
        v.id AS visit_id,
        v.diagnosis,
        v.prescription,
        v.notes,
        v.created_at,
        a.appointment_date,
        a.appointment_time,
        u.full_name AS doctor_name,
        d.specialization
    FROM visits v
    INNER JOIN appointments a ON a.id = v.appointment_id
    INNER JOIN doctors d ON d.id = a.doctor_id
    INNER JOIN users u ON u.id = d.user_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");

$stmt->execute([$patientId]);
$visits = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare lab results query.
$labStmt = $pdo->prepare("
    SELECT id, test_name, result, file_path, created_at
    FROM lab_results
    WHERE visit_id = ?
    ORDER BY created_at DESC
");

$pageTitle = 'My history';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>My medical history</h1>
    <p>View your past visits, prescriptions and laboratory results.</p>
</div>

<?php if (empty($visits)): ?>

    <div class="card">
        <p>You have no recorded visits yet.</p>
    </div>

<?php else: ?>

    <?php foreach ($visits as $visit): ?>

        <div class="card">
            <h2><?= e($visit['doctor_name']) ?></h2>

            <p>
                <strong>Specialization:</strong>
                <?= e($visit['specialization']) ?>
            </p>

            <p>
                <strong>Visit date:</strong>
                <?= e($visit['appointment_date']) ?>
            </p>

            <p>
                <strong>Appointment time:</strong>
                <?= e(substr($visit['appointment_time'], 0, 5)) ?>
            </p>

            <hr>

            <h3>Diagnosis</h3>
            <p><?= e($visit['diagnosis']) ?></p>

            <h3>Prescription</h3>
            <p><?= nl2br(e($visit['prescription'] ?? 'No prescription recorded.')) ?></p>

            <h3>Doctor's notes</h3>
            <p><?= nl2br(e($visit['notes'] ?? 'No additional notes.')) ?></p>

            <hr>

            <h3>Laboratory results</h3>

            <?php
            $labStmt->execute([$visit['visit_id']]);
            $labResults = $labStmt->fetchAll(PDO::FETCH_ASSOC);
            ?>

            <?php if (empty($labResults)): ?>

                <p>No laboratory results available.</p>

            <?php else: ?>

                <?php foreach ($labResults as $lab): ?>

                    <div class="lab-result">
                        <p>
                            <strong>Test name:</strong>
                            <?= e($lab['test_name']) ?>
                        </p>

                        <p>
                            <strong>Result:</strong>
                            <?= e($lab['result'] ?? 'No result recorded.') ?>
                        </p>

                        <p>
                            <strong>Date:</strong>
                            <?= e($lab['created_at']) ?>
                        </p>

                        <?php
                        $labFileName = basename($lab['file_path'] ?? '');

                        $isSafeLabFile =
                            !empty($labFileName) &&
                            $lab['file_path'] ===
                                'uploads/lab-results/' . $labFileName &&
                            preg_match(
                                '/^[a-f0-9]{32}\.(pdf|jpg|jpeg|png|webp)$/i',
                                $labFileName
                            );
                        ?>

                        <?php if ($isSafeLabFile): ?>
                            <p>
                                <a href="<?= BASE_URL ?>/pages/patient/download-lab-result.php?id=<?= (int) $lab['id'] ?>">
                                    View laboratory file
                                </a>
                            </p>
                        <?php endif; ?>
                    </div>

                    <hr>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    <?php endforeach; ?>

<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
