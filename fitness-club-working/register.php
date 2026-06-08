<?php
require_once __DIR__ . '/includes/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = normalize_email((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($fullName === '' || $email === '' || $password === '') {
        set_flash('error', 'Заполните обязательные поля: ФИО, email и пароль.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Введите корректный email.');
    } elseif (strlen($password) < 6) {
        set_flash('error', 'Пароль должен быть не менее 6 символов.');
    } elseif ($phone !== '' && !preg_match('/^[0-9+()\-\s]{7,40}$/', $phone)) {
        set_flash('error', 'Введите корректный телефон.');
    } else {
        $check = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);

        if ($check->fetch()) {
            set_flash('error', 'Пользователь с таким email уже существует.');
        } else {
            try {
                $stmt = db()->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, "client", "active")');
                $stmt->execute([$fullName, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
                $newUserId = (int)db()->lastInsertId();
                $_SESSION['user_id'] = $newUserId;
                create_notification($newUserId, 'Регистрация успешна', 'Аккаунт клиента создан. Теперь можно выбрать абонемент и записаться на тренировку.', 'system');
                log_action($newUserId, 'Регистрация нового клиента');
                set_flash('success', 'Регистрация успешна! Добро пожаловать в личный кабинет.');
                redirect('client/index.php');
            } catch (PDOException) {
                set_flash('error', 'Не удалось зарегистрировать пользователя. Проверьте введенные данные.');
            }
        }
    }
}

$pageTitle = 'Регистрация клиента';
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="card">
        <h1 class="page-title">Стать клиентом</h1>
        <p class="muted">Создается роль клиента. Тренеров и администраторов добавляет администратор.</p>
        <form class="form" method="post" novalidate>
            <label>ФИО
                <input name="full_name" required placeholder="Иван Иванов" value="<?= h($_POST['full_name'] ?? '') ?>">
            </label>
            <label>Email
                <input type="email" name="email" required placeholder="mail@example.ru" value="<?= h($_POST['email'] ?? '') ?>">
            </label>
            <label>Телефон
                <input name="phone" placeholder="+7 ..." value="<?= h($_POST['phone'] ?? '') ?>">
            </label>
            <label>Пароль
                <input type="password" name="password" required minlength="6">
            </label>
            <button class="btn btn-red btn-block" type="submit">Зарегистрироваться</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
