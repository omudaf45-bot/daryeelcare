
<?php
// pages/doctor/today.php — PART B · TASK 3
// READ: today's appointments of this doctor.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

// 1. Find the logged-in doctor's ID.
$stmt = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$doctorId = $stmt->fetchColumn();

if (!$doctorId) {
    die('Doctor account was not found.');
}

// 2. Get today's appointments for this doctor only.
$stmt = $pdo->prepare("
    SELECT
        a.id AS appointment_id,
        a.patient_id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.status,
        u.full_name AS patient_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u ON u.id = p.user_id
    WHERE a.doctor_id = ?
      AND a.appointment_date = CURDATE()
    ORDER BY a.appointment_time ASC
");

$stmt->execute([$doctorId]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Today's appointments";
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>Today's appointments</h1>
    <p>Manage your appointments for today.</p>
</div>

<div class="card">

    <?php if (empty($appointments)): ?>

        <p>You have no appointments scheduled for today.</p>

    <?php else: ?>

        <?php foreach ($appointments as $appointment): ?>

            <div class="appointment-item">

                <h3><?= e($appointment['patient_name']) ?></h3>

                <p>
                    <strong>Time:</strong>
                    <?= e(substr($appointment['appointment_time'], 0, 5)) ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?= e($appointment['appointment_date']) ?>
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

                    <a
                        href="visit.php?appointment=<?= (int) $appointment['appointment_id'] ?>"
                        class="btn btn-primary"
                    >
                        Record visit
                    </a>

                    <form method="POST" action="no-show.php">
                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="appointment_id"
                            value="<?= (int) $appointment['appointment_id'] ?>"
                        >

                        <button type="submit" class="btn btn-secondary">
                            Mark as no-show
                        </button>
                    </form>

                <?php endif; ?>

                <a
                    href="history.php?patient=<?= (int) $appointment['patient_id'] ?>"
                    class="btn btn-secondary"
                >
                    Patient history
                </a>

            </div>

            <hr>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
