<?php
require_once __DIR__ . '/config.php';
$user = current_user();
$pageTitle = $pageTitle ?? 'Drive Fit IS';
$bodyClass = $bodyClass ?? '';
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= h(url('assets/css/style.css')) ?>">
</head>
<body class="<?= h($bodyClass) ?>">
<header class="topbar">
    <a class="brand" href="<?= h(url('index.php')) ?>">
        <span class="brand-mark">DF</span>
        <span>Drive Fit</span>
    </a>
    <button class="menu-toggle" type="button" data-menu-toggle>☰</button>
    <nav class="main-nav" data-main-nav>
        <?php if (!$user): ?>
            <a href="<?= h(url('index.php')) ?>">Главная</a>
            <a href="<?= h(url('login.php')) ?>">Вход</a>
            <a class="btn btn-red btn-small" href="<?= h(url('register.php')) ?>">Стать клиентом</a>
        <?php elseif ($user['role'] === 'client'): ?>
            <a href="<?= h(url('client/index.php')) ?>">Кабинет</a>
            <a href="<?= h(url('client/schedule.php')) ?>">Расписание</a>
            <a href="<?= h(url('client/bookings.php')) ?>">Мои записи</a>
            <a href="<?= h(url('client/subscription.php')) ?>">Покупки</a>
            <a href="<?= h(url('client/trainers.php')) ?>">Тренеры</a>
            <a href="<?= h(url('client/notes.php')) ?>">Заметки</a>
            <a href="<?= h(url('client/notifications.php')) ?>">Уведомления</a>
            <a href="<?= h(url('logout.php')) ?>">Выход</a>
        <?php elseif ($user['role'] === 'trainer'): ?>
            <a href="<?= h(url('trainer/index.php')) ?>">Кабинет</a>
            <a href="<?= h(url('trainer/workouts.php')) ?>">Тренировки</a>
            <a href="<?= h(url('trainer/bookings.php')) ?>">Записи</a>
            <a href="<?= h(url('trainer/comments.php')) ?>">Комментарии</a>
            <a href="<?= h(url('logout.php')) ?>">Выход</a>
        <?php else: ?>
            <a href="<?= h(url('admin/index.php')) ?>">Панель</a>
            <a href="<?= h(url('admin/users.php')) ?>">Пользователи</a>
            <a href="<?= h(url('admin/workouts.php')) ?>">Расписание</a>
            <a href="<?= h(url('admin/reports.php')) ?>">Отчеты</a>
            <a href="<?= h(url('logout.php')) ?>">Выход</a>
        <?php endif; ?>
    </nav>
</header>
<?php if ($user): ?>
<div class="user-strip">
    <div class="container strip-content">
        <span><?= h($user['full_name']) ?></span>
        <strong><?= h(role_name($user['role'])) ?></strong>
    </div>
</div>
<?php endif; ?>
<main>
<?php if ($messages = flash()): ?>
    <div class="container flash-wrap">
        <?php foreach ($messages as $type => $message): ?>
            <div class="flash <?= h($type) ?>"><?= h($message) ?></div>
        <?php endforeach; clear_flash(); ?>
    </div>
<?php endif; ?>
