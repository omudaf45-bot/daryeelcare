
<?php
// pages/doctor/visit.php
// PART B - TASK 3: Record a doctor's visit safely.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$appointmentId = filter_input(INPUT_GET, 'appointment', FILTER_VALIDATE_INT);

if (!$appointmentId && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointmentId = filter_input(INPUT_POST, 'appointment_id', FILTER_VALIDATE_INT);
}

if (!$appointmentId || $appointmentId < 1) {
    http_response_code(400);
    exit('Invalid appointment ID.');
}

$error = '';
$success = isset($_GET['saved']) && $_GET['saved'] === '1';

// Get this doctor's database ID.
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

// Process visit form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $prescription = trim($_POST['prescription'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($diagnosis === '') {
        $error = 'Diagnosis is required.';
    } elseif (strlen($diagnosis) > 255) {
        $error = 'Diagnosis must not exceed 255 characters.';
    } else {
        try {
            $pdo->beginTransaction();

            // Lock the appointment while recording the visit.
            $stmt = $pdo->prepare(
                "SELECT id, status
                 FROM appointments
                 WHERE id = ? AND doctor_id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$appointmentId, $doctorId]);
            $appointment = $stmt->fetch();

            if (!$appointment) {
                throw new RuntimeException(
                    'This appointment does not belong to your account.'
                );
            }

            if ($appointment['status'] !== 'booked') {
                throw new RuntimeException(
                    'Only booked appointments can be recorded.'
                );
            }

            // Prevent a second visit for the same appointment.
            $stmt = $pdo->prepare(
                'SELECT id FROM visits WHERE appointment_id = ? LIMIT 1'
            );
            $stmt->execute([$appointmentId]);

            if ($stmt->fetch()) {
                throw new RuntimeException(
                    'A visit has already been recorded for this appointment.'
                );
            }

            // Insert the visit.
            $stmt = $pdo->prepare(
                'INSERT INTO visits
                 (appointment_id, diagnosis, prescription, notes)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $appointmentId,
                $diagnosis,
                $prescription !== '' ? $prescription : null,
                $notes !== '' ? $notes : null
            ]);

            // Mark the appointment as completed.
            $stmt = $pdo->prepare(
                "UPDATE appointments
                 SET status = 'completed'
                 WHERE id = ? AND doctor_id = ? AND status = 'booked'"
            );

            $stmt->execute([$appointmentId, $doctorId]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'The appointment could not be marked as completed.'
                );
            }

            $pdo->commit();

            redirect(
                BASE_URL . '/pages/doctor/visit.php?appointment='
                . $appointmentId . '&saved=1'
            );
            exit;

        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Something went wrong while recording the visit.';
        }
    }
}

// Load appointment details for this doctor.
$stmt = $pdo->prepare(
    "SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.status,
        u.full_name AS patient_name
     FROM appointments a
     INNER JOIN patients p ON p.id = a.patient_id
     INNER JOIN users u ON u.id = p.user_id
     WHERE a.id = ? AND a.doctor_id = ?
     LIMIT 1"
);

$stmt->execute([$appointmentId, $doctorId]);
$appointment = $stmt->fetch();

if (!$appointment) {
    http_response_code(404);
    exit('Appointment not found or you do not have permission to access it.');
}

// Load an existing visit, if one exists.
$stmt = $pdo->prepare(
    'SELECT diagnosis, prescription, notes, created_at
     FROM visits
     WHERE appointment_id = ?
     LIMIT 1'
);
$stmt->execute([$appointmentId]);
$existingVisit = $stmt->fetch();

$pageTitle = 'Record a visit';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>Record a visit</h1>
    <p>Enter the patient's visit details below.</p>
</div>

<div class="card">
    <h2>Appointment details</h2>

    <p>
        <strong>Patient:</strong>
        <?= e($appointment['patient_name']) ?>
    </p>

    <p>
        <strong>Date:</strong>
        <?= e($appointment['appointment_date']) ?>
    </p>

    <p>
        <strong>Time:</strong>
        <?= e($appointment['appointment_time']) ?>
    </p>

    <p>
        <strong>Reason:</strong>
        <?= e($appointment['reason'] ?? 'Not provided') ?>
    </p>

    <p>
        <strong>Status:</strong>
        <?= e($appointment['status']) ?>
    </p>
</div>

<?php if ($success && $existingVisit): ?>
    <div class="alert alert-success">
        Visit recorded successfully. The appointment is now completed.
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-error">
        <?= e($error) ?>
    </div>
<?php endif; ?>

<?php if ($existingVisit): ?>

    <div class="card">
        <h2>Recorded visit</h2>

        <p>
            <strong>Diagnosis:</strong><br>
            <?= nl2br(e($existingVisit['diagnosis'])) ?>
        </p>

        <p>
            <strong>Prescription:</strong><br>
            <?= nl2br(e($existingVisit['prescription'] ?? 'None')) ?>
        </p>

        <p>
            <strong>Notes:</strong><br>
            <?= nl2br(e($existingVisit['notes'] ?? 'None')) ?>
        </p>
    </div>

<?php elseif ($appointment['status'] === 'booked'): ?>

    <div class="card">
        <h2>Visit information</h2>

        <form method="post">
            <?= csrf_field() ?>

            <input
                type="hidden"
                name="appointment_id"
                value="<?= (int) $appointmentId ?>"
            >

            <label>
                Diagnosis
                <input
                    type="text"
                    name="diagnosis"
                    maxlength="255"
                    value="<?= e($_POST['diagnosis'] ?? '') ?>"
                    required
                >
            </label>

            <label>
                Prescription
                <textarea
                    name="prescription"
                    rows="4"
                ><?= e($_POST['prescription'] ?? '') ?></textarea>
            </label>

            <label>
                Notes
                <textarea
                    name="notes"
                    rows="4"
                ><?= e($_POST['notes'] ?? '') ?></textarea>
            </label>

            <button type="submit" class="btn btn-primary">
                Save visit and complete appointment
            </button>
        </form>
    </div>

<?php else: ?>

    <div class="alert alert-error">
        This appointment cannot receive a new visit.
    </div>

<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
