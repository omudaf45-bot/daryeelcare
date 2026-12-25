
<?php
// pages/doctor/history.php
// PART B - TASK 3: View a patient's past visits.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

// Validate patient ID.
$patientId = filter_input(INPUT_GET, 'patient', FILTER_VALIDATE_INT);

if (!$patientId || $patientId < 1) {
    http_response_code(400);
    exit('Invalid patient ID.');
}

// Find the current doctor's ID.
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

// Check that this patient has had an appointment with this doctor.
$stmt = $pdo->prepare(
    "SELECT
        p.id,
        u.full_name
     FROM patients p
     INNER JOIN users u ON u.id = p.user_id
     WHERE p.id = ?
       AND EXISTS (
           SELECT 1
           FROM appointments a
           WHERE a.patient_id = p.id
             AND a.doctor_id = ?
       )
     LIMIT 1"
);

$stmt->execute([$patientId, $doctorId]);
$patient = $stmt->fetch();

if (!$patient) {
    http_response_code(404);
    exit('Patient not found or you do not have permission to view this history.');
}

// Get this patient's visits with this doctor.
$stmt = $pdo->prepare(
    "SELECT
        v.id,
        v.diagnosis,
        v.prescription,
        v.notes,
        v.created_at,
        a.appointment_date,
        a.appointment_time
     FROM visits v
     INNER JOIN appointments a ON a.id = v.appointment_id
     WHERE a.patient_id = ?
       AND a.doctor_id = ?
     ORDER BY a.appointment_date DESC, a.appointment_time DESC"
);

$stmt->execute([$patientId, $doctorId]);
$visits = $stmt->fetchAll();

$pageTitle = 'Patient history';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>Patient history</h1>
    <p>Medical visit records for this patient.</p>
</div>

<div class="card">
    <h2><?= e($patient['full_name']) ?></h2>
    <p class="muted">Patient medical history</p>
</div>

<?php if (!$visits): ?>

    <div class="card">
        <p>No recorded visits found for this patient.</p>
    </div>

<?php else: ?>

    <?php foreach ($visits as $visit): ?>

        <div class="card">
            <h2>
                Visit: <?= e($visit['appointment_date']) ?>
            </h2>

            <p>
                <strong>Time:</strong>
                <?= e($visit['appointment_time']) ?>
            </p>

            <p>
                <strong>Diagnosis:</strong><br>
                <?= nl2br(e($visit['diagnosis'])) ?>
            </p>

            <p>
                <strong>Prescription:</strong><br>
                <?= nl2br(e($visit['prescription'] ?? 'Not provided')) ?>
            </p>

            <p>
                <strong>Notes:</strong><br>
                <?= nl2br(e($visit['notes'] ?? 'None')) ?>
            </p>

        </div>

    <?php endforeach; ?>

<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
