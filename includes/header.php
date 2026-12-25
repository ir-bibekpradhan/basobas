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
        <button class="nav-toggle" type="button" aria-label="Menu" data-nav-toggle><?= icon('grid', 24) ?></button>
        <nav class="nav-links" data-nav>
            <a href="<?= url('/search.php') ?>">Find rooms</a>
            <?php if ($navUser): ?>
                <a href="<?= url(dashboard_path($navUser['role'])) ?>">Dashboard</a>
                <span class="nav-icons">
                    <?php if ($navUser['role'] === 'tenant'): ?>
                        <a class="nav-icon" href="<?= url('/tenant/preferences.php') ?>" title="My preferences" aria-label="My preferences"><?= icon('sliders') ?><span class="nav-label">My preferences</span></a>
                    <?php elseif ($navUser['role'] === 'landlord'): ?>
                        <a class="nav-icon" href="<?= url('/landlord/room_form.php') ?>" title="Add a room" aria-label="Add a room"><?= icon('plus') ?><span class="nav-label">Add a room</span></a>
                    <?php endif; ?>
                    <a class="nav-icon" href="<?= url('/notifications.php') ?>" title="Notifications" aria-label="Notifications">
                        <?= icon('bell') ?><span class="nav-label">Notifications</span>
                        <?php if ($unread > 0): ?><span class="count"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?>
                    </a>
                    <a class="nav-icon" href="<?= url('/profile.php') ?>" title="My profile (<?= e($navUser['name']) ?>)" aria-label="My profile"><?= icon('user') ?><span class="nav-label">My profile</span></a>
                    <form method="post" action="<?= url('/logout.php') ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="nav-icon nav-button" title="Log out" aria-label="Log out"><?= icon('logout') ?><span class="nav-label">Log out</span></button>
                    </form>
                </span>
            <?php else: ?>
                <a href="<?= url('/login.php') ?>">Log in</a>
                <a class="btn btn-primary btn-small" href="<?= url('/register.php') ?>">Sign up</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container page">
    <?php show_flash(); ?>
