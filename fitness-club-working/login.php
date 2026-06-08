<?php
require_once __DIR__ . '/includes/config.php';

if (current_user()) {
    redirect(dashboard_for_role(current_user()['role']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = normalize_email((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        set_flash('error', 'Введите email и пароль.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('error', 'Введите корректный email.');
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['status'] !== 'active') {
                set_flash('error', 'Учетная запись заблокирована. Вход в систему невозможен.');
            } else {
                $_SESSION['user_id'] = (int)$user['id'];
                log_action((int)$user['id'], 'Вход в систему');
                redirect(dashboard_for_role($user['role']));
            }
        } else {
            set_flash('error', 'Неверный email или пароль.');
        }
    }
}

$pageTitle = 'Вход';
$bodyClass = 'auth-page';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
    <div class="card">
        <h1 class="page-title">Вход</h1>
        <p class="muted">Введите email и пароль для открытия личного кабинета.</p>
        <form class="form" method="post" novalidate>
            <label>Email
                <input type="email" name="email" required placeholder="client@fitclub.local" value="<?= h($_POST['email'] ?? '') ?>">
            </label>
            <label>Пароль
                <input type="password" name="password" required placeholder="123456">
            </label>
            <button class="btn btn-red btn-block" type="submit">Войти</button>
        </form>
        <p class="muted">Нет аккаунта? <a class="text-red" href="<?= h(url('register.php')) ?>">Зарегистрироваться</a></p>
        <div class="card" style="box-shadow:none;background:#fafafa">
            <b>Демо:</b><br>
            admin@fitclub.local / 123456<br>
            trainer@fitclub.local / 123456<br>
            client@fitclub.local / 123456
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
