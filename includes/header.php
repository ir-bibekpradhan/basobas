<?php
// header.php - the top of every page: <head>, navigation bar and flash messages.
// Set $pageTitle before including this file. Set $useMap = true on pages that show a map.
$navUser = current_user();
$unread = $navUser ? (int) db_value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$navUser['id']]) : 0;
$pageTitle = $pageTitle ?? 'Basobas';
$useMap = $useMap ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Basobas</title>
    <link rel="icon" href="<?= url('/assets/img/favicon.svg') ?>" type="image/svg+xml">
    <?php if ($useMap): ?>
        <link rel="stylesheet" href="<?= url('/assets/vendor/leaflet/leaflet.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>">
</head>
<body>
<header class="navbar">
    <div class="container nav-inner">
        <a class="brand" href="<?= url('/') ?>"><span class="brand-mark">B</span>Basobas</a>
        <button class="nav-toggle" type="button" aria-label="Menu" data-nav-toggle>&#9776;</button>
        <nav class="nav-links" data-nav>
            <a href="<?= url('/search.php') ?>">Find rooms</a>
            <?php if ($navUser): ?>
                <a href="<?= url(dashboard_path($navUser['role'])) ?>">Dashboard</a>
                <?php if ($navUser['role'] === 'tenant'): ?>
                    <a href="<?= url('/tenant/preferences.php') ?>">My preferences</a>
                <?php elseif ($navUser['role'] === 'landlord'): ?>
                    <a href="<?= url('/landlord/room_form.php') ?>">Add room</a>
                <?php endif; ?>
                <a href="<?= url('/notifications.php') ?>">Notifications<?php if ($unread > 0): ?> <span class="count"><?= $unread ?></span><?php endif; ?></a>
                <form method="post" action="<?= url('/logout.php') ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="nav-button">Log out (<?= e(explode(' ', $navUser['name'])[0]) ?>)</button>
                </form>
            <?php else: ?>
                <a href="<?= url('/login.php') ?>">Log in</a>
                <a class="btn btn-primary btn-small" href="<?= url('/register.php') ?>">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container page">
    <?php show_flash(); ?>
