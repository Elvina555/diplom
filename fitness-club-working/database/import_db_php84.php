<?php
declare(strict_types=1);

/**
 * Установщик базы данных для PHP 8.4.
 * Откройте: /database/import_db_php84.php
 * Скрипт создаёт БД, полностью пересоздаёт таблицы и сохраняет настройки подключения.
 */

$configFile = dirname(__DIR__) . '/includes/db_config.local.php';
$schemaFile = __DIR__ . '/fitness_club_schema.sql';
$fullSqlFile = __DIR__ . '/fitness_club.sql';

$defaults = [
    'host' => 'MySQL-8.4',
    'port' => '3306',
    'name' => 'fitness_club_diploma',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4',
];

if (file_exists($configFile)) {
    $saved = require $configFile;
    if (is_array($saved)) {
        $defaults = array_replace($defaults, $saved);
    }
}

$values = $defaults;
$message = '';
$ok = false;
$details = [];

function post_value(string $key, array $defaults): string
{
    return trim((string)($_POST[$key] ?? $defaults[$key] ?? ''));
}

function save_db_config(string $file, array $config): void
{
    $content = "<?php\nreturn " . var_export($config, true) . ";\n";
    if (file_put_contents($file, $content) === false) {
        throw new RuntimeException('Не удалось сохранить файл настроек includes/db_config.local.php. Проверьте права на папку includes.');
    }
}

function safe_database_name(string $name): string
{
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
        throw new InvalidArgumentException('Имя базы данных может содержать только латинские буквы, цифры и символ _.');
    }
    return $name;
}

function split_sql_statements(string $sql): array
{
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
    $statements = [];
    $buffer = '';
    $inString = false;
    $quote = '';
    $escape = false;
    $length = strlen($sql);

    for ($i = 0; $i < $length; $i++) {
        $ch = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';

        if (!$inString && $ch === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) {
            while ($i < $length && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }
        if (!$inString && $ch === '#') {
            while ($i < $length && $sql[$i] !== "\n") {
                $i++;
            }
            continue;
        }
        if (!$inString && $ch === '/' && $next === '*') {
            $i += 2;
            while ($i < $length - 1 && !($sql[$i] === '*' && $sql[$i + 1] === '/')) {
                $i++;
            }
            $i++;
            continue;
        }

        if ($inString) {
            $buffer .= $ch;
            if ($escape) {
                $escape = false;
                continue;
            }
            if ($ch === '\\') {
                $escape = true;
                continue;
            }
            if ($ch === $quote) {
                $inString = false;
                $quote = '';
            }
            continue;
        }

        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $inString = true;
            $quote = $ch;
            $buffer .= $ch;
            continue;
        }

        if ($ch === ';') {
            $stmt = trim($buffer);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $ch;
    }

    $stmt = trim($buffer);
    if ($stmt !== '') {
        $statements[] = $stmt;
    }
    return $statements;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'host' => post_value('host', $defaults) ?: 'MySQL-8.4',
        'port' => post_value('port', $defaults) ?: '3306',
        'name' => post_value('name', $defaults) ?: 'fitness_club_diploma',
        'user' => post_value('user', $defaults) ?: 'root',
        'pass' => (string)($_POST['pass'] ?? $defaults['pass']),
        'charset' => 'utf8mb4',
    ];

    try {
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('В PHP не включено расширение pdo_mysql. В Open Server/XAMPP включите PHP-расширение MySQL/PDO MySQL и перезапустите сервер.');
        }
        if (!file_exists($schemaFile)) {
            throw new RuntimeException('Файл database/fitness_club_schema.sql не найден.');
        }

        $dbName = safe_database_name($values['name']);
        $port = preg_replace('/\D+/', '', $values['port']) ?: '3306';
        $dsn = 'mysql:host=' . $values['host'] . ';port=' . $port . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $values['user'], $values['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . $dbName . '`');

        $sql = file_get_contents($schemaFile);
        if ($sql === false) {
            throw new RuntimeException('Не удалось прочитать SQL-файл.');
        }

        $count = 0;
        foreach (split_sql_statements($sql) as $statement) {
            $pdo->exec($statement);
            $count++;
        }

        $values['port'] = $port;
        save_db_config($configFile, $values);

        $check = new PDO('mysql:host=' . $values['host'] . ';port=' . $port . ';dbname=' . $dbName . ';charset=utf8mb4', $values['user'], $values['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $tables = (int)$check->query('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()')->fetchColumn();
        $users = (int)$check->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $subscriptions = (int)$check->query('SELECT COUNT(*) FROM subscriptions')->fetchColumn();
        $workouts = (int)$check->query('SELECT COUNT(*) FROM workouts')->fetchColumn();

        $ok = true;
        $details = [
            'Выполнено SQL-команд: ' . $count,
            'Таблиц создано: ' . $tables,
            'Пользователей: ' . $users,
            'Абонементов клиента: ' . $subscriptions,
            'Тренировок в расписании: ' . $workouts,
            'Настройки сохранены: includes/db_config.local.php',
        ];
        $message = 'База данных успешно пересоздана и подключена к сайту.';
    } catch (Throwable $exception) {
        $message = 'Ошибка импорта: ' . $exception->getMessage();
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Импорт базы данных PHP 8.4</title>
    <style>
        *{box-sizing:border-box} body{font-family:Arial,sans-serif;background:#f5f5f5;margin:0;padding:34px;color:#111}
        .box{max-width:940px;margin:auto;background:#fff;border-radius:24px;padding:32px;box-shadow:0 18px 55px rgba(0,0,0,.1)}
        h1{margin:0 0 10px;font-size:34px}.hint{color:#555;line-height:1.6}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin:22px 0}
        label{font-weight:700;font-size:14px} input{width:100%;margin-top:7px;border:1px solid #ddd;border-radius:14px;padding:13px;font-size:15px}
        button,.btn{display:inline-block;background:#e30613;color:#fff;border:0;border-radius:999px;padding:14px 22px;font-weight:800;cursor:pointer;text-decoration:none}.btn.dark{background:#111}.btn.light{background:#eee;color:#111}
        .msg{margin:18px 0;padding:15px 18px;border-radius:16px;background:#fff0f1;border-left:6px solid #e30613;line-height:1.5}.msg.ok{background:#effaf2;border-left-color:#28a745}
        code{background:#eee;padding:3px 6px;border-radius:8px}.actions{display:flex;gap:10px;flex-wrap:wrap}.small{font-size:13px;color:#666}.warn{background:#fff8e8;border:1px solid #f1d28a;border-radius:14px;padding:14px;line-height:1.5}@media(max-width:700px){.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<div class="box">
    <h1>Импорт базы данных</h1>
    <p class="hint">Этот установщик полностью пересоздаёт базу для проекта фитнес-клуба: пользователи, роли, залы, тренировки, записи, уведомления, абонементы, платежи, отзывы, заметки, комментарии тренера и отчёты.</p>
    <div class="warn"><b>Важно:</b> при импорте старые таблицы проекта в выбранной базе будут удалены и созданы заново. Для дипломного демо это самый надёжный вариант, если база была импортирована неправильно.</div>

    <?php if ($message): ?><div class="msg <?= $ok ? 'ok' : '' ?>"><b><?= e($message) ?></b><?php if ($details): ?><ul><?php foreach ($details as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul><?php endif; ?></div><?php endif; ?>

    <form method="post">
        <div class="grid">
            <div><label>Хост MySQL<input name="host" value="<?= e($values['host']) ?>" placeholder="MySQL-8.4"></label></div>
            <div><label>Порт<input name="port" value="<?= e($values['port']) ?>" placeholder="3306"></label></div>
            <div><label>Имя базы данных<input name="name" value="<?= e($values['name']) ?>" placeholder="fitness_club_diploma"></label></div>
            <div><label>Пользователь<input name="user" value="<?= e($values['user']) ?>" placeholder="root"></label></div>
            <div><label>Пароль<input type="password" name="pass" value="<?= e($values['pass']) ?>" placeholder="оставьте пустым, если пароля нет"></label></div>
        </div>
        <div class="actions">
            <button type="submit">Пересоздать и подключить базу</button>
            <a class="btn dark" href="check_db.php">Проверить подключение</a>
            <a class="btn light" href="../index.php">Открыть сайт</a>
        </div>
    </form>

    <p class="small"><b>Open Server / XAMPP:</b> host <code>MySQL-8.4</code>, port <code>3306</code>, user <code>root</code>, password обычно пустой. Если не подключается, попробуйте host <code>localhost</code> или <code>127.0.0.1</code>.</p>
    <p><b>Демо-входы после импорта:</b><br>
        Администратор: admin@fitclub.local / 123456<br>
        Тренер: trainer@fitclub.local / 123456<br>
        Клиент: client@fitclub.local / 123456
    </p>
    <p class="small">Для ручного импорта через phpMyAdmin используйте файл <code>database/fitness_club_diploma.sql</code> или <code>database/fitness_club.sql</code>.</p>
</div>
</body>
</html>
