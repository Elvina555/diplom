<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('client');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $stmt = db()->prepare('SELECT b.*, w.title, w.workout_type FROM bookings b JOIN workouts w ON w.id=b.workout_id WHERE b.id=? AND b.user_id=? LIMIT 1');
    $stmt->execute([$bookingId, $user['id']]);
    $booking = $stmt->fetch();

    if (!$booking || !in_array($booking['status'], ['pending', 'confirmed'], true)) {
        set_flash('error', 'Запись не найдена или ее уже нельзя отменить.');
    } else {
        db()->beginTransaction();
        try {
            $stmt = db()->prepare('UPDATE bookings SET status="cancelled" WHERE id=? AND user_id=? AND status IN ("pending","confirmed")');
            $stmt->execute([$bookingId, $user['id']]);
            if ($booking['status'] === 'confirmed') {
                increment_balance((int)$user['id'], $booking['workout_type']);
            }
            create_notification((int)$user['id'], 'Запись отменена', 'Вы отменили запись на тренировку "' . $booking['title'] . '".', 'booking');
            log_action((int)$user['id'], 'Отмена записи на тренировку: ' . $booking['title']);
            db()->commit();
            set_flash('success', 'Запись отменена. Если посещение было списано, оно возвращено в активный абонемент.');
        } catch (Throwable) {
            db()->rollBack();
            set_flash('error', 'Не удалось отменить запись.');
        }
    }
    redirect('client/bookings.php');
}

$stmt = db()->prepare('
SELECT b.*, w.title, w.start_at, w.end_at, w.workout_type, h.name hall_name, u.full_name trainer_name
FROM bookings b
JOIN workouts w ON w.id=b.workout_id
JOIN halls h ON h.id=w.hall_id
JOIN users u ON u.id=w.trainer_id
WHERE b.user_id=?
ORDER BY w.start_at DESC
');
$stmt->execute([$user['id']]);
$bookings = $stmt->fetchAll();

$pageTitle = 'Мои записи';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Мои <span>записи</span></h1><p>Управление заявками: просмотр статуса, отмена, история посещений.</p></div></section>
<section class="panel">
    <div class="container">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Тренировка</th><th>Дата</th><th>Тренер</th><th>Зал</th><th>Статус</th><th>Действие</th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td><?= h($b['title']) ?><br><span class="muted"><?= $b['workout_type'] === 'personal' ? 'Персональная' : 'Групповая' ?></span></td>
                        <td><?= h(date('d.m.Y H:i', strtotime($b['start_at']))) ?></td>
                        <td><?= h($b['trainer_name']) ?></td>
                        <td><?= h($b['hall_name']) ?></td>
                        <td><span class="badge <?= h(booking_status_badge($b['status'])) ?>"><?= h(status_name($b['status'])) ?></span></td>
                        <td>
                            <?php if (in_array($b['status'], ['pending','confirmed'], true)): ?>
                            <form method="post">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                                <button class="btn btn-outline btn-small" data-confirm="Отменить запись?" type="submit">Отменить</button>
                            </form>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$bookings): ?><tr><td colspan="6">Записей пока нет.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
