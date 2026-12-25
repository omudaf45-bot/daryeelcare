<?php
// index.php — the public home page
require_once __DIR__ . '/includes/auth.php';

// A logged-in user goes straight to their own dashboard.
if (is_logged_in()) {
    redirect(dashboard_path($_SESSION['role']));
}

$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div>
        <span class="chip"><i class="icon ic-pulse"></i> Clinic appointments · Galkacyo</span>
        <h1>Book your doctor online. <span>No more waiting in line.</span></h1>
        <p class="lead">DaryeelCare lets patients book a fixed time with a doctor, lets doctors see their day, and keeps every visit record safe in one place.</p>
        <div class="actions">
            <a class="btn btn-primary btn-lg" href="<?= BASE_URL ?>/pages/register.php">Create a patient account</a>
            <a class="btn btn-light btn-lg" href="<?= BASE_URL ?>/pages/login.php">Log in</a>
        </div>
        <div class="stats">
            <div><b>3</b><span>departments</span></div>
            <div><b>1 min</b><span>to book a visit</span></div>
            <div><b>24/7</b><span>online booking</span></div>
        </div>
    </div>
    <div class="hero-visual">
        <div class="card">
            <div class="appt-top">
                <span class="icon-box"><i class="icon ic-calendar"></i></span>
                <div><small>Next appointment</small><b>Tuesday · 09:30</b></div>
                <span class="chip">Booked</span>
            </div>
            <div class="appt-doc">
                <span class="avatar">A</span>
                <div><b>Dr. Abdi Warsame</b><span>General Medicine · Room 4</span></div>
            </div>
        </div>
        <div class="card mini">
            <span class="icon-box"><i class="icon ic-clock"></i></span>
            <div><b>Arrive at your time</b><span>Your place is saved. No queue at the door.</span></div>
        </div>
        <div class="card mini">
            <span class="icon-box"><i class="icon ic-shield"></i></span>
            <div><b>Your records are private</b><span>Only you and your doctor can see them.</span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <div><p class="eyebrow">Our departments</p><h2>Care for the whole family</h2></div>
    </div>
    <div class="grid3">
        <div class="card feature"><span class="icon-box"><i class="icon ic-pulse"></i></span><h3>General Medicine</h3><p>Fever, infections and regular check-ups.</p></div>
        <div class="card feature"><span class="icon-box"><i class="icon ic-smile"></i></span><h3>Pediatrics</h3><p>Care for children under 15 years.</p></div>
        <div class="card feature"><span class="icon-box"><i class="icon ic-heart"></i></span><h3>Maternity</h3><p>Pregnancy check-ups and mother care.</p></div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
