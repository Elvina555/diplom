<?php
declare(strict_types=1);

/**
 * Подключение к MySQL через PDO для PHP 8.4.
 * Если установщик базы уже запускался, настройки берутся из includes/db_config.local.php.
 */

$configFile = dirname(__DIR__) . '/includes/db_config.local.php';
$config = [
    'host' => 'localhost',
    'port' => '3306',
    'name' => 'fitness_club_diploma',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4',
];

if (file_exists($configFile)) {
    $saved = require $configFile;
    if (is_array($saved)) {
        $config = array_replace($config, $saved);
    }
}

if (!extension_loaded('pdo_mysql')) {
    exit('Ошибка: в PHP не включено расширение pdo_mysql.');
}

$dsn = 'mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';dbname=' . $config['name'] . ';charset=' . $config['charset'];

try {
    $pdo = new PDO($dsn, $config['user'], $config['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    exit('Ошибка подключения к базе данных: ' . $exception->getMessage());
}
