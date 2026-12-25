<?php
// includes/header.php
// The top of every page: <head>, logo and navigation. The menu changes with the user's role.
require_once __DIR__ . '/auth.php';
$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<header class="topbar">
    <a class="logo" href="<?= BASE_URL ?>/index.php">
        <span class="logo-mark"><i class="icon ic-pulse"></i></span> <?= APP_NAME ?>
    </a>
    <nav>
        <?php if ($user): ?>
            <a href="<?= BASE_URL . dashboard_path($user['role']) ?>">Dashboard</a>
            <span class="who">
                <span class="avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                <span><?= e($user['name']) ?></span>
                <span class="badge badge-<?= e($user['role']) ?>"><?= e($user['role']) ?></span>
            </span>
            <form method="post" action="<?= BASE_URL ?>/pages/logout.php" class="inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-light"><i class="icon ic-logout"></i> Log out</button>
            </form>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/index.php">Home</a>
            <a href="<?= BASE_URL ?>/pages/login.php">Log in</a>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/pages/register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
    <?= show_flash() ?>
