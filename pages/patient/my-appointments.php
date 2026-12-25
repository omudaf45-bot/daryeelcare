
<?php
// pages/patient/my-appointments.php — PART B · TASK 2
// READ: show upcoming and past appointments of this patient.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

// 1. Find the logged-in patient's ID.
$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

if (!$patientId) {
    die('Patient account was not found.');
}

// 2. Get this patient's appointments.
$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.status,
        u.full_name AS doctor_name,
        d.specialization
    FROM appointments a
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users u ON u.id = d.user_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");

$stmt->execute([$patientId]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 3. Separate upcoming and past appointments.
$upcoming = [];
$past = [];
$now = new DateTime();

foreach ($appointments as $appointment) {
    $appointmentDate = new DateTime(
        $appointment['appointment_date'] . ' ' .
        $appointment['appointment_time']
    );

    if ($appointmentDate >= $now) {
        $upcoming[] = $appointment;
    } else {
        $past[] = $appointment;
    }
}

$pageTitle = 'My appointments';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>My appointments</h1>
    <p>View and manage your appointments.</p>
</div>

<div class="card">
    <h2>Upcoming appointments</h2>

    <?php if (empty($upcoming)): ?>
        <p>You have no upcoming appointments.</p>
    <?php else: ?>

        <?php foreach ($upcoming as $appointment): ?>
            <div class="appointment-item">
                <h3><?= e($appointment['doctor_name']) ?></h3>

                <p>
                    <strong>Specialization:</strong>
                    <?= e($appointment['specialization']) ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?= e($appointment['appointment_date']) ?>
                </p>

                <p>
                    <strong>Time:</strong>
                    <?= e(substr($appointment['appointment_time'], 0, 5)) ?>
                </p>

                <p>
                    <strong>Reason:</strong>
                    <?= e($appointment['reason'] ?? 'Not provided') ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?= e($appointment['status']) ?>
                </p>

                <?php if ($appointment['status'] === 'booked'): ?>
                    <form method="POST" action="cancel.php">
                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="appointment_id"
                            value="<?= (int) $appointment['id'] ?>"
                        >

                        <label for="cancel_reason_<?= (int) $appointment['id'] ?>">
                            Reason for cancellation
                        </label>

                        <textarea
                            id="cancel_reason_<?= (int) $appointment['id'] ?>"
                            name="cancel_reason"
                            maxlength="255"
                            required
                            placeholder="Enter your reason"
                        ></textarea>

                        <button type="submit" class="btn btn-primary">
                            Cancel appointment
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            <hr>
        <?php endforeach; ?>

    <?php endif; ?>
</div>

<div class="card">
    <h2>Past appointments</h2>

    <?php if (empty($past)): ?>
        <p>You have no past appointments.</p>
    <?php else: ?>

        <?php foreach ($past as $appointment): ?>
            <div class="appointment-item">
                <h3><?= e($appointment['doctor_name']) ?></h3>

                <p>
                    <strong>Specialization:</strong>
                    <?= e($appointment['specialization']) ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?= e($appointment['appointment_date']) ?>
                </p>

                <p>
                    <strong>Time:</strong>
                    <?= e(substr($appointment['appointment_time'], 0, 5)) ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?= e($appointment['status']) ?>
                </p>
            </div>
            <hr>
        <?php endforeach; ?>

    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
