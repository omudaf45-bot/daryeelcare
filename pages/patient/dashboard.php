<?php
// pages/patient/dashboard.php — only a logged-in patient can open this page
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');            // authorisation: check the role on EVERY private page

$user = current_user();
$pageTitle = 'My dashboard';
require __DIR__ . '/../../includes/header.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">My dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>patient</b>. Your pages are listed below.</p>
    </div>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</section>

<div class="section section-head"><h2>My clinic</h2></div>
<div class="tiles">
    <a class="tile" href="<?= BASE_URL ?>/pages/patient/book.php">
        <span class="icon-box"><i class="icon ic-calendar"></i></span>
        <b>Book appointment</b><span>Department, doctor, date, time</span><em>Your task</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/patient/my-appointments.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b>My appointments</b><span>Upcoming and past, cancel</span><em>Your task</em>
    </a>
    <a class="tile" href="<?= BASE_URL ?>/pages/patient/history.php">
        <span class="icon-box"><i class="icon ic-file"></i></span>
        <b>My history</b><span>Diagnosis, prescription, lab results</span><em>Your task</em>
    </a>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
