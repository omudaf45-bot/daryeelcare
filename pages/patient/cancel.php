<?php
// pages/patient/cancel.php — PART B · TASK 2
// UPDATE: cancel one upcoming appointment with a reason.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

// Only POST requests are allowed.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/patient/my-appointments.php');
}

check_csrf();

// 1. Get the logged-in patient's ID.
$stmt = $pdo->prepare('SELECT id FROM patients WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$patientId = $stmt->fetchColumn();

if (!$patientId) {
    flash('error', 'Patient account was not found.');
    redirect('/pages/patient/my-appointments.php');
}

// 2. Read and validate the submitted data.
$appointmentId = filter_input(
    INPUT_POST,
    'appointment_id',
    FILTER_VALIDATE_INT
);

$reason = trim($_POST['cancel_reason'] ?? '');

if (!$appointmentId || $appointmentId < 1) {
    flash('error', 'Invalid appointment.');
    redirect('/pages/patient/my-appointments.php');
}

if ($reason === '') {
    flash('error', 'Please provide a reason for cancellation.');
    redirect('/pages/patient/my-appointments.php');
}

if (strlen($reason) > 255) {
    flash('error', 'The cancellation reason must not exceed 255 characters.');
    redirect('/pages/patient/my-appointments.php');
}

// 3. Cancel only this patient's future booked appointment.
$stmt = $pdo->prepare("
    UPDATE appointments
    SET
        status = 'cancelled',
        cancel_reason = ?,
        slot_active = NULL
    WHERE id = ?
      AND patient_id = ?
      AND status = 'booked'
      AND (
          appointment_date > CURDATE()
          OR (
              appointment_date = CURDATE()
              AND appointment_time > CURTIME()
          )
      )
");

$stmt->execute([$reason, $appointmentId, $patientId]);

// 4. Show the result.
if ($stmt->rowCount() === 1) {
    flash('success', 'Your appointment was cancelled successfully.');
} else {
    flash('error', 'Appointment could not be cancelled. It may not belong to you or may no longer be available.');
}

redirect('/pages/patient/my-appointments.php');