
<?php
// pages/doctor/no-show.php
// PART B - TASK 3: Mark a booked appointment as no-show.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

// Only POST requests are allowed.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/pages/doctor/today.php');
    exit;
}

check_csrf();

$appointmentId = filter_input(
    INPUT_POST,
    'appointment_id',
    FILTER_VALIDATE_INT
);

if (!$appointmentId || $appointmentId < 1) {
    flash('error', 'Invalid appointment.');
    redirect(BASE_URL . '/pages/doctor/today.php');
    exit;
}

// Find the current doctor's ID.
$stmt = $pdo->prepare(
    'SELECT id FROM doctors WHERE user_id = ? LIMIT 1'
);
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

if (!$doctor) {
    flash('error', 'Doctor account not found.');
    redirect(BASE_URL . '/pages/doctor/today.php');
    exit;
}

// Update only this doctor's booked appointment.
$stmt = $pdo->prepare(
    "UPDATE appointments
     SET status = 'no_show'
     WHERE id = ?
       AND doctor_id = ?
       AND status = 'booked'"
);

$stmt->execute([
    $appointmentId,
    $doctor['id']
]);

if ($stmt->rowCount() === 1) {
    flash('success', 'Appointment marked as no-show.');
} else {
    flash(
        'error',
        'Appointment could not be marked as no-show. It may not belong to you or is no longer booked.'
    );
}

redirect(BASE_URL . '/pages/doctor/today.php');
exit;
