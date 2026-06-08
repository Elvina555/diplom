<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('trainer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    $stmt = db()->prepare('
    SELECT b.*, w.title, w.workout_type, w.capacity,
           COUNT(CASE WHEN b2.status IN ("pending","confirmed","visited") THEN 1 END) busy
    FROM bookings b
    JOIN workouts w ON w.id=b.workout_id
    LEFT JOIN bookings b2 ON b2.workout_id=w.id
    WHERE b.id=? AND w.trainer_id=?
    GROUP BY b.id, w.id');
    $stmt->execute([$bookingId, $user['id']]);
    $booking = $stmt->fetch();

    if (!$booking) {
        set_flash('error', 'Запись не найдена.');
        redirect('trainer/bookings.php');
    }

    if ($action === 'confirm') {
        if ($booking['status'] !== 'pending') {
            set_flash('error', 'Подтвердить можно только ожидающую запись.');
        } elseif ((int)$booking['busy'] > (int)$booking['capacity']) {
            set_flash('error', 'Нет свободных мест на эту тренировку.');
        } elseif (!active_balance((int)$booking['user_id'], $booking['workout_type'])) {
            set_flash('error', 'У клиента нет активного абонемента.');
        } else {
            db()->beginTransaction();
            try {
                decrement_balance((int)$booking['user_id'], $booking['workout_type']);
                $stmt = db()->prepare('UPDATE bookings SET status="confirmed" WHERE id=?');
                $stmt->execute([$bookingId]);
                create_notification((int)$booking['user_id'], 'Запись подтверждена', 'Тренер подтвердил запись на "' . $booking['title'] . '". Посещение списано из абонемента.', 'booking');
                db()->commit();
                set_flash('success', 'Запись подтверждена.');
            } catch (Throwable) {
                db()->rollBack();
                set_flash('error', 'Не удалось подтвердить запись.');
            }
        }
    } elseif ($action === 'cancel') {
        if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
            set_flash('error', 'Эту запись уже нельзя отменить.');
        } else {
            db()->beginTransaction();
            try {
                $stmt = db()->prepare('UPDATE bookings SET status="cancelled" WHERE id=?');
                $stmt->execute([$bookingId]);
                if ($booking['status'] === 'confirmed') {
                    increment_balance((int)$booking['user_id'], $booking['workout_type']);
                }
                create_notification((int)$booking['user_id'], 'Запись отменена', 'Тренер отменил запись на "' . $booking['title'] . '".', 'booking');
                db()->commit();
                set_flash('success', 'Запись отменена.');
            } catch (Throwable) {
                db()->rollBack();
                set_flash('error', 'Не удалось отменить запись.');
            }
        }
    } elseif ($action === 'visited') {
        if (!in_array($booking['status'], ['confirmed', 'pending'], true)) {
            set_flash('error', 'Отметить посещение можно только для активной записи.');
        } else {
            db()->beginTransaction();
            try {
                if ($booking['status'] === 'pending' && !decrement_balance((int)$booking['user_id'], $booking['workout_type'])) {
                    throw new RuntimeException('У клиента нет активного абонемента.');
                }
                $stmt = db()->prepare('UPDATE bookings SET status="visited" WHERE id=?');
                $stmt->execute([$bookingId]);
                $stmt = db()->prepare('INSERT IGNORE INTO attendance (booking_id, client_id, workout_id, marked_by) VALUES (?, ?, ?, ?)');
                $stmt->execute([$bookingId, $booking['user_id'], $booking['workout_id'], $user['id']]);
                create_notification((int)$booking['user_id'], 'Посещение отмечено', 'Тренер отметил посещение "' . $booking['title'] . '".', 'booking');
                db()->commit();
                set_flash('success', 'Посещение отмечено.');
            } catch (Throwable $e) {
                db()->rollBack();
                set_flash('error', $e->getMessage() ?: 'Не удалось отметить посещение.');
            }
        }
    }
    redirect('trainer/bookings.php');
}

$stmt = db()->prepare('
SELECT b.*, c.full_name client_name, c.email client_email, w.title, w.start_at, w.workout_type, h.name hall_name
FROM bookings b
JOIN users c ON c.id=b.user_id
JOIN workouts w ON w.id=b.workout_id
JOIN halls h ON h.id=w.hall_id
WHERE w.trainer_id=?
ORDER BY w.start_at DESC, b.status
');
$stmt->execute([$user['id']]);
$bookings = $stmt->fetchAll();

$pageTitle = 'Записи клиентов';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Записи <span>клиентов</span></h1><p>Подтверждение, отмена записи и отметка посещения.</p></div></section>
<section class="panel"><div class="container">
    <div class="table-wrap"><table>
        <thead><tr><th>Клиент</th><th>Тренировка</th><th>Дата</th><th>Зал</th><th>Статус</th><th>Действия</th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
        <tr>
            <td><?= h($b['client_name']) ?><br><span class="muted"><?= h($b['client_email']) ?></span></td>
            <td><?= h($b['title']) ?><br><span class="muted"><?= $b['workout_type']==='personal'?'Персональная':'Групповая' ?></span></td>
            <td><?= h(date('d.m.Y H:i', strtotime($b['start_at']))) ?></td>
            <td><?= h($b['hall_name']) ?></td>
            <td><span class="badge <?= h(booking_status_badge($b['status'])) ?>"><?= h(status_name($b['status'])) ?></span></td>
            <td class="action-cell"><div class="actions actions-column">
                <?php if ($b['status'] === 'pending'): ?>
                    <form method="post"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button name="action" value="confirm" class="btn btn-red btn-small" data-confirm="Подтвердить запись клиента?">Подтвердить</button></form>
                <?php endif; ?>
                <?php if (in_array($b['status'], ['pending','confirmed'], true)): ?>
                    <form method="post"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button name="action" value="cancel" class="btn btn-outline btn-small" data-confirm="Отменить запись клиента?">Отменить</button></form>
                    <form method="post"><input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>"><button name="action" value="visited" class="btn btn-black btn-small" data-confirm="Отметить посещение?">Посетил</button></form>
                <?php else: ?>—<?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$bookings): ?><tr><td colspan="6">Записей пока нет.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
