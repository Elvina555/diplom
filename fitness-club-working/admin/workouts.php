<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('admin');

$halls = db()->query('SELECT * FROM halls ORDER BY name')->fetchAll();
$trainers = db()->query('SELECT id, full_name FROM users WHERE role="trainer" AND status="active" ORDER BY full_name')->fetchAll();
$plans = db()->query('SELECT * FROM subscription_plans ORDER BY is_active DESC, plan_type, price')->fetchAll();
$minWorkoutDatetime = date('Y-m-d\TH:i');

$hallMap = [];
foreach ($halls as $hall) {
    $hallMap[(int)$hall['id']] = $hall;
}
$trainerMap = [];
foreach ($trainers as $trainer) {
    $trainerMap[(int)$trainer['id']] = $trainer;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_workout') {
        $id = (int)($_POST['workout_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $workoutType = ($_POST['workout_type'] ?? '') === 'personal' ? 'personal' : 'group';
        $trainerId = (int)($_POST['trainer_id'] ?? 0);
        $hallId = (int)($_POST['hall_id'] ?? 0);
        $startRaw = (string)($_POST['start_at'] ?? '');
        $endRaw = (string)($_POST['end_at'] ?? '');
        $startTs = strtotime($startRaw);
        $endTs = strtotime($endRaw);
        $capacity = max(1, (int)($_POST['capacity'] ?? 1));
        $price = max(0, (float)($_POST['price'] ?? 0));
        $status = (string)($_POST['status'] ?? 'scheduled');
        $errors = [];

        if ($title === '') {
            $errors[] = 'Введите название тренировки.';
        }
        if (!isset($trainerMap[$trainerId])) {
            $errors[] = 'Выберите активного тренера.';
        }
        if (!isset($hallMap[$hallId])) {
            $errors[] = 'Выберите существующий зал.';
        }
        if (!$startTs || !$endTs) {
            $errors[] = 'Введите дату и время начала и окончания.';
        } elseif ($endTs <= $startTs) {
            $errors[] = 'Время окончания должно быть позже времени начала.';
        }
        if ($status === 'scheduled' && $startTs && $startTs < time()) {
            $errors[] = 'Нельзя ставить тренировку на прошедшую дату.';
        }
        if (!is_valid_workout_status($status)) {
            $errors[] = 'Выберите корректный статус тренировки.';
        }
        if (isset($hallMap[$hallId]) && $capacity > (int)$hallMap[$hallId]['capacity']) {
            $errors[] = 'Количество мест не должно превышать вместимость выбранного зала.';
        }

        $startSql = $startTs ? date('Y-m-d H:i:s', $startTs) : '';
        $endSql = $endTs ? date('Y-m-d H:i:s', $endTs) : '';

        if (!$errors && $status === 'scheduled') {
            $hallConflict = db()->prepare('SELECT id FROM workouts WHERE id<>? AND status="scheduled" AND hall_id=? AND start_at < ? AND end_at > ? LIMIT 1');
            $hallConflict->execute([$id, $hallId, $endSql, $startSql]);
            if ($hallConflict->fetch()) {
                $errors[] = 'Невозможно сохранить тренировку: в выбранном зале уже есть занятие на это время.';
            }

            $trainerConflict = db()->prepare('SELECT id FROM workouts WHERE id<>? AND status="scheduled" AND trainer_id=? AND start_at < ? AND end_at > ? LIMIT 1');
            $trainerConflict->execute([$id, $trainerId, $endSql, $startSql]);
            if ($trainerConflict->fetch()) {
                $errors[] = 'Невозможно сохранить тренировку: выбранный тренер уже занят в это время.';
            }
        }

        if ($errors) {
            set_flash('error', implode(' ', $errors));
        } else {
            if ($id > 0) {
                $current = db()->prepare('SELECT status FROM workouts WHERE id=? LIMIT 1');
                $current->execute([$id]);
                $oldWorkout = $current->fetch();
                if (!$oldWorkout) {
                    set_flash('error', 'Тренировка не найдена.');
                    redirect('admin/workouts.php');
                }

                db()->beginTransaction();
                try {
                    $stmt = db()->prepare('UPDATE workouts SET title=?, description=?, workout_type=?, trainer_id=?, hall_id=?, start_at=?, end_at=?, capacity=?, price=?, status=? WHERE id=?');
                    $stmt->execute([$title, $description, $workoutType, $trainerId, $hallId, $startSql, $endSql, $capacity, $price, $status, $id]);

                    $stmtN = db()->prepare('SELECT user_id, status FROM bookings WHERE workout_id=? AND status IN ("pending","confirmed")');
                    $stmtN->execute([$id]);
                    $bookingUsers = $stmtN->fetchAll();

                    if ($status === 'cancelled' && $oldWorkout['status'] !== 'cancelled') {
                        foreach ($bookingUsers as $row) {
                            if ($row['status'] === 'confirmed') {
                                increment_balance((int)$row['user_id'], $workoutType);
                            }
                            create_notification((int)$row['user_id'], 'Тренировка отменена', 'Администратор отменил тренировку "' . $title . '".', 'schedule');
                        }
                        $stmtCancel = db()->prepare('UPDATE bookings SET status="cancelled" WHERE workout_id=? AND status IN ("pending","confirmed")');
                        $stmtCancel->execute([$id]);
                    } else {
                        foreach ($bookingUsers as $row) {
                            create_notification((int)$row['user_id'], 'Изменение расписания', 'Администратор изменил тренировку "' . $title . '".', 'schedule');
                        }
                    }

                    log_action((int)$user['id'], 'Изменение тренировки администратором: ' . $title);
                    db()->commit();
                    set_flash('success', 'Тренировка обновлена.');
                } catch (Throwable) {
                    db()->rollBack();
                    set_flash('error', 'Не удалось обновить тренировку.');
                }
            } else {
                try {
                    $stmt = db()->prepare('INSERT INTO workouts (title, description, workout_type, trainer_id, hall_id, start_at, end_at, capacity, price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$title, $description, $workoutType, $trainerId, $hallId, $startSql, $endSql, $capacity, $price, $status]);
                    log_action((int)$user['id'], 'Создание тренировки администратором: ' . $title);
                    set_flash('success', 'Тренировка создана.');
                } catch (Throwable) {
                    set_flash('error', 'Не удалось создать тренировку.');
                }
            }
        }
    } elseif ($action === 'add_hall') {
        $name = trim((string)($_POST['name'] ?? ''));
        $capacity = max(1, (int)($_POST['capacity'] ?? 1));
        $description = trim((string)($_POST['description'] ?? ''));

        if ($name === '') {
            set_flash('error', 'Введите название зала.');
        } else {
            try {
                $stmt = db()->prepare('INSERT INTO halls (name, capacity, description) VALUES (?, ?, ?)');
                $stmt->execute([$name, $capacity, $description]);
                log_action((int)$user['id'], 'Добавлен зал: ' . $name);
                set_flash('success', 'Зал добавлен.');
            } catch (Throwable) {
                set_flash('error', 'Не удалось добавить зал.');
            }
        }
    } elseif ($action === 'add_plan') {
        $name = trim((string)($_POST['plan_name'] ?? ''));
        $planType = ($_POST['plan_type'] ?? '') === 'personal_training' ? 'personal_training' : 'subscription';
        $price = max(0, (float)($_POST['price'] ?? 0));
        $durationDays = max(1, (int)($_POST['duration_days'] ?? 30));
        $visitsCount = max(0, (int)($_POST['visits_count'] ?? 0));
        $personalCount = max(0, (int)($_POST['personal_sessions_count'] ?? 0));
        $description = trim((string)($_POST['description'] ?? ''));
        $isActive = ($_POST['is_active'] ?? '1') === '1' ? 1 : 0;
        $errors = [];

        if ($name === '') {
            $errors[] = 'Введите название тарифного плана.';
        }
        if ($price <= 0) {
            $errors[] = 'Укажите стоимость тарифа больше нуля.';
        }
        if ($planType === 'subscription' && $visitsCount <= 0) {
            $errors[] = 'Для абонемента укажите количество групповых посещений.';
        }
        if ($planType === 'personal_training' && $personalCount <= 0) {
            $errors[] = 'Для персонального пакета укажите количество персональных тренировок.';
        }

        if ($errors) {
            set_flash('error', implode(' ', $errors));
        } else {
            try {
                $stmt = db()->prepare('INSERT INTO subscription_plans (name, plan_type, price, duration_days, visits_count, personal_sessions_count, description, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$name, $planType, $price, $durationDays, $visitsCount, $personalCount, $description, $isActive]);
                log_action((int)$user['id'], 'Создан тарифный план: ' . $name);
                set_flash('success', 'Тарифный план добавлен и доступен клиентам.');
            } catch (Throwable) {
                set_flash('error', 'Не удалось создать тарифный план.');
            }
        }
    }
    redirect('admin/workouts.php');
}

$workouts = db()->query('
SELECT w.*, h.name hall_name, u.full_name trainer_name
FROM workouts w
JOIN halls h ON h.id=w.hall_id
JOIN users u ON u.id=w.trainer_id
ORDER BY w.start_at DESC
')->fetchAll();

$pageTitle = 'Управление расписанием';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Расписание, <span>залы и тарифы</span></h1><p>Создание тренировок, управление расписанием, залами, тарифными планами и уведомления клиентов об изменениях.</p></div></section>
<section class="panel"><div class="container">
    <div class="grid grid-3" style="margin-bottom:24px">
        <div class="card">
            <h2>Новая тренировка</h2>
            <form class="form" method="post" novalidate>
                <input type="hidden" name="action" value="save_workout">
                <label>Название<input name="title" required></label>
                <label>Описание<textarea name="description"></textarea></label>
                <div class="form-row">
                    <label>Тип<select name="workout_type"><option value="group">Групповая</option><option value="personal">Персональная</option></select></label>
                    <label>Тренер<select name="trainer_id" required><?php foreach ($trainers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= h($t['full_name']) ?></option><?php endforeach; ?></select></label>
                </div>
                <div class="form-row">
                    <label>Зал<select name="hall_id" required><?php foreach ($halls as $h): ?><option value="<?= (int)$h['id'] ?>"><?= h($h['name']) ?></option><?php endforeach; ?></select></label>
                    <label>Мест<input type="number" name="capacity" value="10" min="1"></label>
                </div>
                <div class="form-row">
                    <label>Начало<input type="datetime-local" name="start_at" min="<?= h($minWorkoutDatetime) ?>" required></label>
                    <label>Окончание<input type="datetime-local" name="end_at" min="<?= h($minWorkoutDatetime) ?>" required></label>
                </div>
                <label>Цена<input type="number" name="price" value="0" min="0" step="0.01"></label>
                <input type="hidden" name="status" value="scheduled">
                <button class="btn btn-red" type="submit">Создать</button>
            </form>
        </div>
        <div class="card dark">
            <h2>Добавить зал</h2>
            <form class="form" method="post" novalidate>
                <input type="hidden" name="action" value="add_hall">
                <label>Название<input name="name" required></label>
                <label>Вместимость<input type="number" name="capacity" min="1" value="10"></label>
                <label>Описание<textarea name="description"></textarea></label>
                <button class="btn btn-red" type="submit">Добавить зал</button>
            </form>
        </div>
        <div class="card">
            <h2>Добавить тариф</h2>
            <form class="form" method="post" novalidate>
                <input type="hidden" name="action" value="add_plan">
                <label>Название<input name="plan_name" required placeholder="Карта Start 8"></label>
                <label>Тип<select name="plan_type"><option value="subscription">Абонемент</option><option value="personal_training">Персональные тренировки</option></select></label>
                <div class="form-row">
                    <label>Цена<input type="number" name="price" value="0" min="0" step="0.01"></label>
                    <label>Срок, дней<input type="number" name="duration_days" value="30" min="1"></label>
                </div>
                <div class="form-row">
                    <label>Групповых<input type="number" name="visits_count" value="8" min="0"></label>
                    <label>Персональных<input type="number" name="personal_sessions_count" value="0" min="0"></label>
                </div>
                <label>Описание<textarea name="description"></textarea></label>
                <label>Статус<select name="is_active"><option value="1">Активен</option><option value="0">Скрыт</option></select></label>
                <button class="btn btn-red" type="submit">Добавить тариф</button>
            </form>
        </div>
    </div>

    <div class="section-head"><h2>Тарифные планы</h2></div>
    <div class="table-wrap" style="margin-bottom:24px"><table><thead><tr><th>Название</th><th>Тип</th><th>Цена</th><th>Срок</th><th>Посещения</th><th>Статус</th></tr></thead><tbody>
    <?php foreach ($plans as $plan): ?>
        <tr><td><?= h($plan['name']) ?></td><td><?= $plan['plan_type']==='personal_training'?'Персональные':'Абонемент' ?></td><td><?= number_format((float)$plan['price'],0,'.',' ') ?> ₽</td><td><?= (int)$plan['duration_days'] ?> дней</td><td><?= (int)$plan['visits_count'] ?> / <?= (int)$plan['personal_sessions_count'] ?></td><td><?= (int)$plan['is_active'] ? 'Активен' : 'Скрыт' ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>

    <div class="section-head"><h2>Расписание</h2><p>Для каждого занятия отдельно показано, платное оно или бесплатное.</p></div>
    <div class="table-wrap"><table><thead><tr><th>Тренировка</th><th>Тренер</th><th>Зал</th><th>Дата</th><th>Места и оплата</th><th>Статус</th><th>Сохранить</th></tr></thead><tbody>
    <?php foreach ($workouts as $w): ?>
    <tr>
        <form method="post">
            <td><input name="title" value="<?= h($w['title']) ?>" required><textarea name="description"><?= h($w['description']) ?></textarea><select name="workout_type"><option value="group" <?= $w['workout_type']==='group'?'selected':'' ?>>Групповая</option><option value="personal" <?= $w['workout_type']==='personal'?'selected':'' ?>>Персональная</option></select></td>
            <td><select name="trainer_id" required><?php foreach ($trainers as $t): ?><option value="<?= (int)$t['id'] ?>" <?= (int)$t['id']===(int)$w['trainer_id']?'selected':'' ?>><?= h($t['full_name']) ?></option><?php endforeach; ?></select></td>
            <td><select name="hall_id" required><?php foreach ($halls as $h): ?><option value="<?= (int)$h['id'] ?>" <?= (int)$h['id']===(int)$w['hall_id']?'selected':'' ?>><?= h($h['name']) ?></option><?php endforeach; ?></select></td>
            <td><input type="datetime-local" name="start_at" value="<?= h(date('Y-m-d\TH:i', strtotime($w['start_at']))) ?>" required><input type="datetime-local" name="end_at" value="<?= h(date('Y-m-d\TH:i', strtotime($w['end_at']))) ?>" required></td>
            <td><input type="number" name="capacity" value="<?= (int)$w['capacity'] ?>" min="1"><input type="number" name="price" value="<?= h((string)$w['price']) ?>" min="0" step="0.01"><?php if ((float)$w['price'] > 0): ?><span class="badge warning" style="margin-top:8px">Платное: <?= number_format((float)$w['price'], 0, '.', ' ') ?> ₽</span><?php else: ?><span class="badge success" style="margin-top:8px">Бесплатное</span><?php endif; ?></td>
            <td><select name="status"><option value="scheduled" <?= $w['status']==='scheduled'?'selected':'' ?>>Запланирована</option><option value="cancelled" <?= $w['status']==='cancelled'?'selected':'' ?>>Отменена</option><option value="completed" <?= $w['status']==='completed'?'selected':'' ?>>Завершена</option></select></td>
            <td><input type="hidden" name="action" value="save_workout"><input type="hidden" name="workout_id" value="<?= (int)$w['id'] ?>"><button class="btn btn-black btn-small" type="submit">OK</button></td>
        </form>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
