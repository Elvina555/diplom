<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = normalize_email((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $role = (string)($_POST['role'] ?? 'client');
        $status = (string)($_POST['status'] ?? 'active');
        $password = (string)($_POST['password'] ?? '');
        $password = $password !== '' ? $password : '123456';
        $errors = [];

        if ($fullName === '') {
            $errors[] = 'Введите ФИО пользователя.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Введите корректный email.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Пароль должен быть не менее 6 символов.';
        }
        if (!is_valid_role($role)) {
            $errors[] = 'Выберите корректную роль.';
        }
        if (!is_valid_user_status($status)) {
            $errors[] = 'Выберите корректный статус.';
        }

        $check = db()->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'Пользователь с таким email уже существует.';
        }

        if ($errors) {
            set_flash('error', implode(' ', $errors));
        } else {
            try {
                $stmt = db()->prepare('INSERT INTO users (full_name, email, phone, role, status, password_hash) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$fullName, $email, $phone, $role, $status, password_hash($password, PASSWORD_DEFAULT)]);
                log_action((int)$user['id'], 'Создан пользователь: ' . $email);
                set_flash('success', 'Пользователь создан.');
            } catch (PDOException) {
                set_flash('error', 'Не удалось создать пользователя. Возможно, email уже занят.');
            }
        }
    } elseif ($action === 'update') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = normalize_email((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $role = (string)($_POST['role'] ?? 'client');
        $status = (string)($_POST['status'] ?? 'active');
        $errors = [];

        if ($fullName === '') {
            $errors[] = 'Введите ФИО пользователя.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Введите корректный email.';
        }
        if (!is_valid_role($role)) {
            $errors[] = 'Выберите корректную роль.';
        }
        if (!is_valid_user_status($status)) {
            $errors[] = 'Выберите корректный статус.';
        }

        $check = db()->prepare('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1');
        $check->execute([$email, $targetId]);
        if ($check->fetch()) {
            $errors[] = 'Пользователь с таким email уже существует.';
        }

        if ($targetId === (int)$user['id'] && $status === 'blocked') {
            $errors[] = 'Нельзя заблокировать собственную учетную запись.';
        }

        if ($errors) {
            set_flash('error', implode(' ', $errors));
        } else {
            try {
                $stmt = db()->prepare('UPDATE users SET full_name=?, email=?, phone=?, role=?, status=? WHERE id=?');
                $stmt->execute([$fullName, $email, $phone, $role, $status, $targetId]);
                log_action((int)$user['id'], 'Обновлен пользователь: ' . $email);
                set_flash('success', 'Пользователь обновлен.');
            } catch (PDOException) {
                set_flash('error', 'Не удалось обновить пользователя.');
            }
        }
    }
    redirect('admin/users.php');
}

$users = db()->query('SELECT * FROM users ORDER BY role, full_name')->fetchAll();

$pageTitle = 'Управление пользователями';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Пользователи и <span>роли</span></h1><p>Создание и редактирование клиентов, тренеров и администраторов.</p></div></section>
<section class="panel"><div class="container">
    <div class="card" style="margin-bottom:24px">
        <h2>Добавить пользователя</h2>
        <form class="form" method="post" novalidate>
            <input type="hidden" name="action" value="create">
            <div class="form-row">
                <label>ФИО<input name="full_name" required></label>
                <label>Email<input type="email" name="email" required></label>
            </div>
            <div class="form-row">
                <label>Телефон<input name="phone"></label>
                <label>Пароль<input name="password" minlength="6" placeholder="по умолчанию 123456"></label>
            </div>
            <div class="form-row">
                <label>Роль<select name="role"><option value="client">Клиент</option><option value="trainer">Тренер</option><option value="admin">Администратор</option></select></label>
                <label>Статус<select name="status"><option value="active">Активен</option><option value="blocked">Заблокирован</option></select></label>
            </div>
            <button class="btn btn-red" type="submit">Создать</button>
        </form>
    </div>
    <div class="table-wrap"><table><thead><tr><th>ФИО</th><th>Email</th><th>Телефон</th><th>Роль</th><th>Статус</th><th>Сохранить</th></tr></thead><tbody>
    <?php foreach ($users as $u): ?>
    <tr>
        <form method="post">
            <td><input name="full_name" value="<?= h($u['full_name']) ?>" required></td>
            <td><input type="email" name="email" value="<?= h($u['email']) ?>" required></td>
            <td><input name="phone" value="<?= h($u['phone']) ?>"></td>
            <td><select name="role"><option value="client" <?= $u['role']==='client'?'selected':'' ?>>Клиент</option><option value="trainer" <?= $u['role']==='trainer'?'selected':'' ?>>Тренер</option><option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>Администратор</option></select></td>
            <td><select name="status"><option value="active" <?= $u['status']==='active'?'selected':'' ?>>Активен</option><option value="blocked" <?= $u['status']==='blocked'?'selected':'' ?>>Заблокирован</option></select></td>
            <td><input type="hidden" name="action" value="update"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="btn btn-black btn-small" type="submit">OK</button></td>
        </form>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
