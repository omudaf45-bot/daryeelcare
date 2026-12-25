
<?php
// pages/admin/dashboard.php
// PART B - TASK 4: Admin dashboard with real daily statistics.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('admin');

$user = current_user();

// Count today's appointments by status.
$stmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_appointments,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
        SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END) AS no_shows
     FROM appointments
     WHERE appointment_date = CURDATE()"
);

$stmt->execute();
$stats = $stmt->fetch();

// Count actual visits linked to today's appointments.
$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS completed_visits
     FROM visits v
     INNER JOIN appointments a ON a.id = v.appointment_id
     WHERE a.appointment_date = CURDATE()"
);

$stmt->execute();
$visitStats = $stmt->fetch();

$totalAppointments = (int) ($stats['total_appointments'] ?? 0);
$completedVisits = (int) ($visitStats['completed_visits'] ?? 0);
$cancelledAppointments = (int) ($stats['cancelled'] ?? 0);
$noShowAppointments = (int) ($stats['no_shows'] ?? 0);

$pageTitle = 'Admin dashboard';
require __DIR__ . '/../../includes/header.php';
?>

<section class="welcome">
    <div>
        <p class="eyebrow">Admin dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>admin</b>. Manage the clinic below.</p>
    </div>

    <span class="chip">
        <i class="icon ic-calendar"></i>
        <?= date('l, j F Y') ?>
    </span>
</section>

<div class="section section-head">
    <h2>Today in numbers</h2>
</div>

<div class="tiles">

    <div class="tile">
        <span class="icon-box">
            <i class="icon ic-calendar"></i>
        </span>
        <b>Appointments</b>
        <strong><?= $totalAppointments ?></strong>
        <span>Today's total appointments</span>
    </div>

    <div class="tile">
        <span class="icon-box">
            <i class="icon ic-check"></i>
        </span>
        <b>Completed visits</b>
        <strong><?= $completedVisits ?></strong>
        <span>Visits recorded today</span>
    </div>

    <div class="tile">
        <span class="icon-box">
            <i class="icon ic-x"></i>
        </span>
        <b>Cancelled</b>
        <strong><?= $cancelledAppointments ?></strong>
        <span>Today's cancelled appointments</span>
    </div>

    <div class="tile">
        <span class="icon-box">
            <i class="icon ic-users"></i>
        </span>
        <b>No-shows</b>
        <strong><?= $noShowAppointments ?></strong>
        <span>Patients who did not attend</span>
    </div>

</div>

<div class="section section-head">
    <h2>Manage the clinic</h2>
</div>

<div class="tiles">

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/departments/index.php">
        <span class="icon-box">
            <i class="icon ic-building"></i>
        </span>
        <b>Departments</b>
        <span>Add and edit clinic sections</span>
        <em>Open</em>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/doctors/index.php">
        <span class="icon-box">
            <i class="icon ic-users"></i>
        </span>
        <b>Doctors</b>
        <span>Add, edit and deactivate doctors</span>
        <em>Open</em>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/schedules/index.php">
        <span class="icon-box">
            <i class="icon ic-clock"></i>
        </span>
        <b>Schedules</b>
        <span>Working days and hours</span>
        <em>Open</em>
    </a>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
