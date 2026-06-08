<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('client');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'book') {
    $workoutId = (int)($_POST['workout_id'] ?? 0);

    $stmt = db()->prepare('SELECT w.*, COUNT(CASE WHEN b.status IN ("pending","confirmed","visited") THEN 1 END) busy FROM workouts w LEFT JOIN bookings b ON b.workout_id=w.id WHERE w.id=? GROUP BY w.id');
    $stmt->execute([$workoutId]);
    $workout = $stmt->fetch();

    if (!$workout || $workout['status'] !== 'scheduled' || strtotime($workout['start_at']) < time()) {
        set_flash('error', 'Тренировка недоступна для записи.');
    } elseif ((int)$workout['busy'] >= (int)$workout['capacity']) {
        set_flash('error', 'Нет свободных мест на эту тренировку.');
    } elseif (!active_balance((int)$user['id'], $workout['workout_type'])) {
        set_flash('error', 'Для записи необходим активный абонемент.');
    } else {
        db()->beginTransaction();
        try {
            $existing = db()->prepare('SELECT id, status FROM bookings WHERE user_id=? AND workout_id=? LIMIT 1');
            $existing->execute([$user['id'], $workoutId]);
            $booking = $existing->fetch();

            if ($booking && in_array($booking['status'], ['pending', 'confirmed', 'visited'], true)) {
                db()->rollBack();
                set_flash('error', 'Вы уже записаны на эту тренировку.');
            } else {
                if (!decrement_balance((int)$user['id'], $workout['workout_type'])) {
                    db()->rollBack();
                    set_flash('error', 'Для записи необходим активный абонемент.');
                } elseif ($booking && $booking['status'] === 'cancelled') {
                    $stmt = db()->prepare('UPDATE bookings SET status="confirmed" WHERE id=?');
                    $stmt->execute([(int)$booking['id']]);
                    create_notification((int)$user['id'], 'Запись подтверждена', 'Вы повторно записаны на тренировку "' . $workout['title'] . '". Одно посещение списано из абонемента.', 'booking');
                    log_action((int)$user['id'], 'Повторная запись на тренировку: ' . $workout['title']);
                    db()->commit();
                    set_flash('success', 'Запись создана со статусом «Подтверждена».');
                } else {
                    $stmt = db()->prepare('INSERT INTO bookings (user_id, workout_id, status) VALUES (?, ?, "confirmed")');
                    $stmt->execute([$user['id'], $workoutId]);
                    create_notification((int)$user['id'], 'Запись подтверждена', 'Вы записаны на тренировку "' . $workout['title'] . '". Одно посещение списано из абонемента.', 'booking');
                    log_action((int)$user['id'], 'Запись на тренировку: ' . $workout['title']);
                    db()->commit();
                    set_flash('success', 'Запись создана со статусом «Подтверждена», посещение списано из абонемента.');
                }
            }
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            set_flash('error', 'Не удалось создать запись. Возможно, вы уже записаны на эту тренировку.');
        }
    }
    redirect('client/schedule.php');
}

$stmt = db()->prepare('
SELECT w.*, h.name hall_name, u.full_name trainer_name,
       COALESCE(tr.avg_rating, 0) avg_rating,
       COUNT(CASE WHEN b.status IN ("pending","confirmed","visited") THEN 1 END) busy,
       MAX(CASE WHEN b.user_id = ? AND b.status IN ("pending","confirmed","visited") THEN b.status END) my_status
FROM workouts w
JOIN halls h ON h.id=w.hall_id
JOIN users u ON u.id=w.trainer_id
LEFT JOIN (
    SELECT trainer_id, ROUND(AVG(rating), 1) avg_rating
    FROM reviews
    GROUP BY trainer_id
) tr ON tr.trainer_id=w.trainer_id
LEFT JOIN bookings b ON b.workout_id=w.id
WHERE w.start_at >= NOW() AND w.status="scheduled"
GROUP BY w.id, h.name, u.full_name, tr.avg_rating
ORDER BY w.start_at ASC
');
$stmt->execute([$user['id']]);
$workouts = $stmt->fetchAll();

$pageTitle = 'Расписание тренировок';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <h1>Расписание <span>тренировок</span></h1>
        <p>Просмотр детальной информации, свободных мест и запись на групповые или персональные занятия.</p>
    </div>
</section>
<section class="panel">
    <div class="container grid grid-2">
        <?php foreach ($workouts as $w): ?>
            <div class="card">
                <div class="actions" style="justify-content:space-between">
                    <div class="actions">
                        <span class="badge <?= $w['workout_type'] === 'personal' ? 'dark' : 'red' ?>"><?= $w['workout_type'] === 'personal' ? 'Персональная' : 'Групповая' ?></span>
                        <?php if ((float)$w['price'] > 0): ?>
                            <span class="badge warning">Платное: <?= number_format((float)$w['price'], 0, '.', ' ') ?> ₽</span>
                        <?php else: ?>
                            <span class="badge success">Бесплатное</span>
                        <?php endif; ?>
                    </div>
                    <span class="muted"><?= h(date('d.m.Y H:i', strtotime($w['start_at']))) ?></span>
                </div>
                <h2><?= h($w['title']) ?></h2>
                <p><?= h($w['description']) ?></p>
                <p><b>Тренер:</b> <?= h($w['trainer_name']) ?> · рейтинг <?= h((string)$w['avg_rating']) ?> ★</p>
                <p><b>Зал:</b> <?= h($w['hall_name']) ?> · мест <?= (int)$w['busy'] ?>/<?= (int)$w['capacity'] ?></p>
                <?php if ($w['my_status']): ?>
                    <span class="badge <?= h(booking_status_badge($w['my_status'])) ?>"><?= h(status_name($w['my_status'])) ?></span>
                <?php else: ?>
                    <form method="post">
                        <input type="hidden" name="action" value="book">
                        <input type="hidden" name="workout_id" value="<?= (int)$w['id'] ?>">
                        <button class="btn btn-red" data-confirm="Записаться на эту тренировку?" type="submit">Записаться</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if (!$workouts): ?><div class="card">Будущих тренировок пока нет.</div><?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
