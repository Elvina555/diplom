<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('trainer');

$halls = db()->query('SELECT * FROM halls ORDER BY name')->fetchAll();
$minWorkoutDatetime = date('Y-m-d\TH:i');
$hallMap = [];
foreach ($halls as $hall) {
    $hallMap[(int)$hall['id']] = $hall;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['workout_id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $workoutType = ($_POST['workout_type'] ?? '') === 'personal' ? 'personal' : 'group';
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
            $trainerConflict->execute([$id, $user['id'], $endSql, $startSql]);
            if ($trainerConflict->fetch()) {
                $errors[] = 'Невозможно сохранить тренировку: у вас уже есть занятие на это время.';
            }
        }

        if ($errors) {
            set_flash('error', implode(' ', $errors));
        } else {
            if ($id > 0) {
                $current = db()->prepare('SELECT status FROM workouts WHERE id=? AND trainer_id=? LIMIT 1');
                $current->execute([$id, $user['id']]);
                $oldWorkout = $current->fetch();
                if (!$oldWorkout) {
                    set_flash('error', 'Тренировка не найдена.');
                    redirect('trainer/workouts.php');
                }

                db()->beginTransaction();
                try {
                    $stmt = db()->prepare('UPDATE workouts SET title=?, description=?, workout_type=?, trainer_id=?, hall_id=?, start_at=?, end_at=?, capacity=?, price=?, status=? WHERE id=? AND trainer_id=?');
                    $stmt->execute([$title, $description, $workoutType, $user['id'], $hallId, $startSql, $endSql, $capacity, $price, $status, $id, $user['id']]);

                    $stmtN = db()->prepare('SELECT user_id, status FROM bookings WHERE workout_id=? AND status IN ("pending","confirmed")');
                    $stmtN->execute([$id]);
                    $bookingUsers = $stmtN->fetchAll();

                    if ($status === 'cancelled' && $oldWorkout['status'] !== 'cancelled') {
                        foreach ($bookingUsers as $row) {
                            if ($row['status'] === 'confirmed') {
                                increment_balance((int)$row['user_id'], $workoutType);
                            }
                            create_notification((int)$row['user_id'], 'Тренировка отменена', 'Тренер отменил тренировку "' . $title . '".', 'schedule');
                        }
                        $stmtCancel = db()->prepare('UPDATE bookings SET status="cancelled" WHERE workout_id=? AND status IN ("pending","confirmed")');
                        $stmtCancel->execute([$id]);
                    } else {
                        foreach ($bookingUsers as $row) {
                            create_notification((int)$row['user_id'], 'Расписание изменено', 'Тренер изменил тренировку "' . $title . '". Проверьте дату и статус.', 'schedule');
                        }
                    }
                    log_action((int)$user['id'], 'Изменение тренировки: ' . $title);
                    db()->commit();
                    set_flash('success', 'Тренировка обновлена.');
                } catch (Throwable) {
                    db()->rollBack();
                    set_flash('error', 'Не удалось обновить тренировку.');
                }
            } else {
                try {
                    $stmt = db()->prepare('INSERT INTO workouts (title, description, workout_type, trainer_id, hall_id, start_at, end_at, capacity, price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$title, $description, $workoutType, $user['id'], $hallId, $startSql, $endSql, $capacity, $price, $status]);
                    log_action((int)$user['id'], 'Создание тренировки: ' . $title);
                    set_flash('success', 'Тренировка создана.');
                } catch (Throwable) {
                    set_flash('error', 'Не удалось создать тренировку.');
                }
            }
        }
    }
    redirect('trainer/workouts.php');
}

$stmt = db()->prepare('SELECT w.*, h.name hall_name FROM workouts w JOIN halls h ON h.id=w.hall_id WHERE w.trainer_id=? ORDER BY w.start_at DESC');
$stmt->execute([$user['id']]);
$workouts = $stmt->fetchAll();

$pageTitle = 'Тренировки тренера';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Мои <span>тренировки</span></h1><p>Создание и редактирование групповых и персональных тренировок.</p></div></section>
<section class="panel"><div class="container grid grid-2">
    <div class="card">
        <h2>Создать тренировку</h2>
        <form class="form" method="post" novalidate>
            <input type="hidden" name="action" value="save">
            <label>Название<input name="title" required></label>
            <label>Описание<textarea name="description"></textarea></label>
            <div class="form-row">
                <label>Тип<select name="workout_type"><option value="group">Групповая</option><option value="personal">Персональная</option></select></label>
                <label>Зал<select name="hall_id" required><?php foreach ($halls as $hall): ?><option value="<?= (int)$hall['id'] ?>"><?= h($hall['name']) ?></option><?php endforeach; ?></select></label>
            </div>
            <div class="form-row">
                <label>Начало<input type="datetime-local" name="start_at" min="<?= h($minWorkoutDatetime) ?>" required></label>
                <label>Окончание<input type="datetime-local" name="end_at" min="<?= h($minWorkoutDatetime) ?>" required></label>
            </div>
            <div class="form-row">
                <label>Мест<input type="number" name="capacity" value="10" min="1"></label>
                <label>Цена<input type="number" name="price" value="0" min="0" step="0.01"></label>
            </div>
            <input type="hidden" name="status" value="scheduled">
            <button class="btn btn-red" type="submit">Создать</button>
        </form>
    </div>
    <div class="grid">
        <?php foreach ($workouts as $w): ?>
        <div class="card">
            <h2>Редактирование тренировки</h2>
            <p class="muted">Измените данные занятия и нажмите «Сохранить».</p>
            <form class="form" method="post" novalidate>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="workout_id" value="<?= (int)$w['id'] ?>">
                <label>Название<input name="title" value="<?= h($w['title']) ?>" required></label>
                <label>Описание<textarea name="description"><?= h($w['description']) ?></textarea></label>
                <div class="form-row">
                    <label>Тип<select name="workout_type"><option value="group" <?= $w['workout_type']==='group'?'selected':'' ?>>Групповая</option><option value="personal" <?= $w['workout_type']==='personal'?'selected':'' ?>>Персональная</option></select></label>
                    <label>Зал<select name="hall_id" required><?php foreach ($halls as $hall): ?><option value="<?= (int)$hall['id'] ?>" <?= (int)$hall['id']===(int)$w['hall_id']?'selected':'' ?>><?= h($hall['name']) ?></option><?php endforeach; ?></select></label>
                </div>
                <div class="form-row">
                    <label>Начало<input type="datetime-local" name="start_at" value="<?= h(date('Y-m-d\TH:i', strtotime($w['start_at']))) ?>" required></label>
                    <label>Окончание<input type="datetime-local" name="end_at" value="<?= h(date('Y-m-d\TH:i', strtotime($w['end_at']))) ?>" required></label>
                </div>
                <div class="form-row">
                    <label>Мест<input type="number" name="capacity" value="<?= (int)$w['capacity'] ?>" min="1"></label>
                    <label>Цена<input type="number" name="price" value="<?= h((string)$w['price']) ?>" min="0" step="0.01"><?php if ((float)$w['price'] > 0): ?><span class="badge warning" style="margin-top:8px">Платное: <?= number_format((float)$w['price'], 0, '.', ' ') ?> ₽</span><?php else: ?><span class="badge success" style="margin-top:8px">Бесплатное</span><?php endif; ?></label>
                </div>
                <label>Статус<select name="status"><option value="scheduled" <?= $w['status']==='scheduled'?'selected':'' ?>>Запланирована</option><option value="cancelled" <?= $w['status']==='cancelled'?'selected':'' ?>>Отменена</option><option value="completed" <?= $w['status']==='completed'?'selected':'' ?>>Завершена</option></select></label>
                <button class="btn btn-black" type="submit">Сохранить</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
