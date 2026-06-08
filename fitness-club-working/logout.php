<?php
require_once __DIR__ . '/includes/config.php';
if (!empty($_SESSION['user_id'])) {
    log_action((int)$_SESSION['user_id'], 'Выход из системы');
}
session_destroy();
session_start();
set_flash('success', 'Вы вышли из системы.');
redirect('login.php');
