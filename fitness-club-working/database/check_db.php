<?php
declare(strict_types=1);

$configFile = dirname(__DIR__) . '/includes/db_config.local.php';
$config = [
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
        $config = array_replace($config, $saved);
    }
}

$checks = [];
function add_check(array &$checks, string $title, bool $ok, string $text): void
{
    $checks[] = ['title' => $title, 'ok' => $ok, 'text' => $text];
}
function table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);
    return (int)$stmt->fetchColumn() > 0;
}
function count_table(PDO $pdo, string $table): int
{
    return (int)$pdo->query('SELECT COUNT(*) FROM `' . str_replace('`', '``', $table) . '`')->fetchColumn();
}

add_check($checks, 'PHP', version_compare(PHP_VERSION, '8.0.0', '>='), 'Текущая версия PHP: ' . PHP_VERSION . '. Проект совместим с PHP 8.0+ и PHP 8.4.');
add_check($checks, 'Расширение pdo_mysql', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'Расширение подключено.' : 'Расширение не подключено. Включите PDO MySQL в настройках PHP.');
add_check($checks, 'SQL-файл для установщика', file_exists(__DIR__ . '/fitness_club_schema.sql'), file_exists(__DIR__ . '/fitness_club_schema.sql') ? 'Файл database/fitness_club_schema.sql найден.' : 'Файл database/fitness_club_schema.sql не найден.');
add_check($checks, 'SQL-файл для phpMyAdmin', file_exists(__DIR__ . '/fitness_club.sql'), file_exists(__DIR__ . '/fitness_club.sql') ? 'Файл database/fitness_club.sql найден.' : 'Файл database/fitness_club.sql не найден.');
add_check($checks, 'Файл настроек сайта', file_exists($configFile), file_exists($configFile) ? 'Найден includes/db_config.local.php.' : 'Файл настроек еще не создан. Откройте импорт базы и сохраните настройки.');

if (extension_loaded('pdo_mysql')) {
    try {
        $pdoServer = new PDO('mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';charset=utf8mb4', $config['user'], $config['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        add_check($checks, 'Подключение к MySQL', true, 'Сервер MySQL доступен: ' . $config['host'] . ':' . $config['port'] . '.');
        $stmt = $pdoServer->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
        $stmt->execute([$config['name']]);
        $dbExists = (bool)$stmt->fetchColumn();
        add_check($checks, 'База данных', $dbExists, $dbExists ? 'База ' . $config['name'] . ' найдена.' : 'База ' . $config['name'] . ' не найдена. Выполните импорт.');
        if ($dbExists) {
            $pdoDb = new PDO('mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';dbname=' . $config['name'] . ';charset=utf8mb4', $config['user'], $config['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
            $requiredTables = ['users','halls','workouts','subscription_plans','subscriptions','bookings','notifications','reviews','client_notes','trainer_client_comments','attendance','payments','user_logs'];
            foreach ($requiredTables as $table) {
                add_check($checks, 'Таблица ' . $table, table_exists($pdoDb, $table), table_exists($pdoDb, $table) ? 'Таблица есть. Записей: ' . count_table($pdoDb, $table) . '.' : 'Таблица отсутствует. Нужно заново импортировать базу.');
            }
            try {
                $admin = (int)$pdoDb->query("SELECT COUNT(*) FROM users WHERE email='admin@fitclub.local' AND role='admin'")->fetchColumn();
                $trainer = (int)$pdoDb->query("SELECT COUNT(*) FROM users WHERE email='trainer@fitclub.local' AND role='trainer'")->fetchColumn();
                $client = (int)$pdoDb->query("SELECT COUNT(*) FROM users WHERE email='client@fitclub.local' AND role='client'")->fetchColumn();
                add_check($checks, 'Демо-пользователи', $admin && $trainer && $client, 'admin: ' . $admin . ', trainer: ' . $trainer . ', client: ' . $client . '.');
            } catch (Throwable $e) {
                add_check($checks, 'Демо-пользователи', false, $e->getMessage());
            }
            try {
                $pdoDb->query('SELECT w.id, u.full_name, h.name FROM workouts w JOIN users u ON u.id=w.trainer_id JOIN halls h ON h.id=w.hall_id LIMIT 1')->fetch();
                add_check($checks, 'Связи расписания', true, 'Связи workouts → users/halls работают.');
            } catch (Throwable $e) {
                add_check($checks, 'Связи расписания', false, $e->getMessage());
            }
        }
    } catch (Throwable $e) {
        add_check($checks, 'Подключение к MySQL', false, $e->getMessage() . '. Проверьте хост, порт, логин и пароль. Для Open Server Panel 6 часто подходит MySQL-8.4, root, пустой пароль. Если не работает, попробуйте localhost или 127.0.0.1.');
    }
}

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Проверка БД</title>
<style>body{font-family:Arial,sans-serif;background:#f5f5f5;color:#111;margin:0;padding:34px}.box{max-width:980px;margin:auto;background:#fff;border-radius:24px;padding:30px;box-shadow:0 18px 55px rgba(0,0,0,.1)}.row{padding:15px 0;border-bottom:1px solid #eee}.status{display:inline-block;border-radius:999px;padding:5px 10px;font-weight:800;margin-right:8px}.ok{background:#e9f8ed;color:#177a34}.bad{background:#fff0f1;color:#e30613}.btn{display:inline-block;margin-top:18px;background:#e30613;color:#fff;text-decoration:none;border-radius:999px;padding:13px 20px;font-weight:800}.btn.dark{background:#111;margin-left:8px}code{background:#eee;padding:3px 6px;border-radius:8px}.hint{color:#555;line-height:1.55}</style></head>
<body><div class="box"><h1>Проверка подключения к базе данных</h1>
<p class="hint">Текущие настройки: <code><?= e((string)$config['host']) ?>:<?= e((string)$config['port']) ?></code>, база <code><?= e((string)$config['name']) ?></code>, пользователь <code><?= e((string)$config['user']) ?></code>.</p>
<?php foreach ($checks as $check): ?><div class="row"><span class="status <?= $check['ok'] ? 'ok' : 'bad' ?>"><?= $check['ok'] ? 'OK' : 'ОШИБКА' ?></span><b><?= e($check['title']) ?></b><br><?= e($check['text']) ?></div><?php endforeach; ?>
<a class="btn" href="import_db_php84.php">Пересоздать / подключить базу</a><a class="btn dark" href="../index.php">Открыть сайт</a>
<p class="hint"><b>Если хотя бы одна таблица отмечена ошибкой:</b> откройте импорт и нажмите «Пересоздать и подключить базу». Старые некорректные таблицы будут заменены правильными.</p>
</div></body></html>
