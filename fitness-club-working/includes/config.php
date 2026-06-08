<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$dbConfig = [
    'host' => 'MySQL-8.4',
    'port' => '3306',
    'name' => 'fitness_club_diploma',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4',
];

$localConfigFile = __DIR__ . '/db_config.local.php';
if (file_exists($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (is_array($localConfig)) {
        $dbConfig = array_replace($dbConfig, $localConfig);
    }
}

define('DB_HOST', (string)$dbConfig['host']);
define('DB_PORT', (string)$dbConfig['port']);
define('DB_NAME', (string)$dbConfig['name']);
define('DB_USER', (string)$dbConfig['user']);
define('DB_PASS', (string)$dbConfig['pass']);
define('DB_CHARSET', (string)$dbConfig['charset']);
define('ROOT_PATH', dirname(__DIR__));

$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$firstSegment = explode('/', trim($scriptDir, '/'))[0] ?? '';
$systemDirs = ['admin', 'client', 'trainer', 'database', 'api', 'assets', 'includes'];
$baseUrl = ($firstSegment && !in_array($firstSegment, $systemDirs, true)) ? '/' . $firstSegment : '';
define('BASE_URL', $baseUrl);

function show_db_error(string $details): never
{
    http_response_code(500);
    $safeDetails = htmlspecialchars($details, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $installer = rtrim(BASE_URL, '/') . '/database/import_db_php84.php';
    $diagnostics = rtrim(BASE_URL, '/') . '/database/check_db.php';
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Нет подключения к базе данных</title><style>body{font-family:Arial,sans-serif;background:#f6f6f6;color:#111;margin:0;padding:40px}.box{max-width:850px;margin:auto;background:#fff;border-radius:20px;padding:30px;box-shadow:0 16px 45px rgba(0,0,0,.12)}h1{margin-top:0}.err{background:#fff0f0;border-left:6px solid #e30613;padding:14px;border-radius:12px}.btn{display:inline-block;margin:12px 10px 0 0;padding:12px 18px;border-radius:999px;background:#e30613;color:#fff;text-decoration:none;font-weight:700}.btn2{background:#111}code{background:#eee;padding:3px 6px;border-radius:6px}</style></head><body><div class="box"><h1>Сайт не видит базу данных</h1><p>Нужно импортировать базу и проверить настройки подключения.</p><div class="err"><b>Ошибка:</b><br>' . $safeDetails . '</div><p>Откройте установщик базы данных:</p><a class="btn" href="' . htmlspecialchars($installer, ENT_QUOTES) . '">Импортировать БД</a><a class="btn btn2" href="' . htmlspecialchars($diagnostics, ENT_QUOTES) . '">Проверить подключение</a><p>По умолчанию используются: <code>MySQL-8.4</code>, порт <code>3306</code>, база <code>fitness_club_diploma</code>, пользователь <code>root</code>, пароль пустой.</p></div></body></html>';
    exit;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!extension_loaded('pdo_mysql')) {
        show_db_error('В PHP не включено расширение pdo_mysql. Включите MySQL/PDO MySQL в настройках Open Server/XAMPP и перезапустите сервер.');
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        show_db_error($exception->getMessage());
    }
    return $pdo;
}

function h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(?string $key = null): array|string|null
{
    if ($key === null) {
        return is_array($_SESSION['flash'] ?? null) ? $_SESSION['flash'] : null;
    }

    return $_SESSION['flash'][$key] ?? null;
}

function set_flash(string $type, string $message): void
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
    $_SESSION['flash'][$type] = $message;
}

function clear_flash(): void
{
    unset($_SESSION['flash']);
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, full_name, email, phone, role, status, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Войдите в систему, чтобы открыть личный кабинет.');
        redirect('login.php');
    }
    return $user;
}

function require_role(array|string $roles): array
{
    $user = require_login();
    $roles = (array)$roles;
    if (!in_array($user['role'], $roles, true)) {
        set_flash('error', 'Недостаточно прав доступа.');
        redirect('index.php');
    }
    return $user;
}

function dashboard_for_role(string $role): string
{
    return match ($role) {
        'admin' => 'admin/index.php',
        'trainer' => 'trainer/index.php',
        default => 'client/index.php',
    };
}

function log_action(?int $userId, string $action): void
{
    try {
        $stmt = db()->prepare('INSERT INTO user_logs (user_id, action, ip_address) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $action, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable) {
        // Журнал не должен ломать основную операцию.
    }
}

function create_notification(int $userId, string $title, string $message, string $type = 'system'): void
{
    $stmt = db()->prepare('INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $title, $message, $type]);
}

function role_name(string $role): string
{
    return match ($role) {
        'admin' => 'Администратор',
        'trainer' => 'Тренер',
        default => 'Клиент',
    };
}

function status_name(string $status): string
{
    return match ($status) {
        'confirmed' => 'Подтверждена',
        'cancelled' => 'Отменена',
        'visited' => 'Посещена',
        'completed' => 'Завершена',
        'scheduled' => 'Запланирована',
        'active' => 'Активен',
        'blocked' => 'Заблокирован',
        'expired' => 'Истек',
        default => 'Ожидает',
    };
}

function booking_status_badge(string $status): string
{
    return match ($status) {
        'confirmed', 'active', 'visited', 'paid' => 'success',
        'cancelled', 'blocked', 'expired' => 'danger',
        default => 'warning',
    };
}

function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function is_valid_role(string $role): bool
{
    return in_array($role, ['client', 'trainer', 'admin'], true);
}

function is_valid_user_status(string $status): bool
{
    return in_array($status, ['active', 'blocked'], true);
}

function is_valid_workout_status(string $status): bool
{
    return in_array($status, ['scheduled', 'cancelled', 'completed'], true);
}

function validate_card_data(string $cardNumberRaw, string $cardHolder, string $cardExpiry, string $cardCvv): array
{
    $errors = [];
    $cardNumber = preg_replace('/\D+/', '', $cardNumberRaw);
    $cardHolder = trim(preg_replace('/\s+/u', ' ', $cardHolder));
    $cardExpiry = trim($cardExpiry);
    $cardCvv = preg_replace('/\D+/', '', $cardCvv);

    if (strlen($cardNumber) < 12 || strlen($cardNumber) > 19) {
        $errors[] = 'Введите номер карты от 12 до 19 цифр.';
    }

    if (strlen($cardHolder) < 3 || !preg_match('/^[A-Za-zА-Яа-яЁё .\-]+$/u', $cardHolder)) {
        $errors[] = 'Введите имя держателя карты буквами.';
    }

    if (!preg_match('/^(0[1-9]|1[0-2])\s*\/\s*(\d{2}|\d{4})$/', $cardExpiry, $matches)) {
        $errors[] = 'Введите срок действия карты в формате ММ/ГГ.';
    } else {
        $month = (int)$matches[1];
        $year = (int)$matches[2];
        if ($year < 100) {
            $year += 2000;
        }
        $expiryDate = DateTime::createFromFormat('!Y-n-j', $year . '-' . $month . '-1');
        if (!$expiryDate || $expiryDate->modify('last day of this month') < new DateTime('today')) {
            $errors[] = 'Срок действия карты истек.';
        }
    }

    if (!preg_match('/^\d{3,4}$/', $cardCvv)) {
        $errors[] = 'Введите CVV/CVC из 3 или 4 цифр.';
    }

    return [$errors, $cardNumber, $cardHolder, $cardExpiry, $cardCvv];
}

function active_balance(int $userId, string $workoutType): ?array
{
    $field = $workoutType === 'personal' ? 'personal_left' : 'visits_left';
    $stmt = db()->prepare("SELECT * FROM subscriptions WHERE user_id = ? AND status = 'active' AND expires_at >= CURDATE() AND $field > 0 ORDER BY expires_at ASC LIMIT 1");
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function decrement_balance(int $userId, string $workoutType): bool
{
    $purchase = active_balance($userId, $workoutType);
    if (!$purchase) {
        return false;
    }
    $field = $workoutType === 'personal' ? 'personal_left' : 'visits_left';
    $stmt = db()->prepare("UPDATE subscriptions SET $field = GREATEST($field - 1, 0), status = IF(expires_at < CURDATE(), 'expired', status) WHERE id = ?");
    $stmt->execute([(int)$purchase['id']]);
    return true;
}

function increment_balance(int $userId, string $workoutType): bool
{
    $leftField = $workoutType === 'personal' ? 'personal_left' : 'visits_left';
    $totalField = $workoutType === 'personal' ? 'personal_total' : 'visits_total';
    $stmt = db()->prepare("SELECT id FROM subscriptions WHERE user_id = ? AND status = 'active' AND expires_at >= CURDATE() AND $leftField < $totalField ORDER BY expires_at ASC LIMIT 1");
    $stmt->execute([$userId]);
    $purchase = $stmt->fetch();
    if (!$purchase) {
        return false;
    }
    $stmt = db()->prepare("UPDATE subscriptions SET $leftField = LEAST($leftField + 1, $totalField) WHERE id = ?");
    $stmt->execute([(int)$purchase['id']]);
    return true;
}
