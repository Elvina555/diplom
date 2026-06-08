<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('client');

$stats = [];
$stats['bookings'] = db()->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ("pending","confirmed")');
$stats['bookings']->execute([$user['id']]);
$activeBookings = (int)$stats['bookings']->fetchColumn();

$stmt = db()->prepare('SELECT COALESCE(SUM(visits_left),0) visits_left, COALESCE(SUM(personal_left),0) personal_left FROM subscriptions WHERE user_id = ? AND status = "active" AND expires_at >= CURDATE()');
$stmt->execute([$user['id']]);
$balance = $stmt->fetch();

$stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$stmt->execute([$user['id']]);
$unread = (int)$stmt->fetchColumn();

$stmt = db()->prepare('SELECT b.*, w.title, w.start_at, w.workout_type, u.full_name trainer FROM bookings b JOIN workouts w ON w.id=b.workout_id JOIN users u ON u.id=w.trainer_id WHERE b.user_id=? ORDER BY w.start_at ASC LIMIT 5');
$stmt->execute([$user['id']]);
$bookings = $stmt->fetchAll();

$stmt = db()->prepare('
SELECT w.*, h.name hall_name, u.full_name trainer_name,
       COUNT(CASE WHEN b.status IN ("pending","confirmed","visited") THEN 1 END) busy,
       MAX(CASE WHEN b.user_id = ? AND b.status IN ("pending","confirmed","visited") THEN b.status END) my_status
FROM workouts w
JOIN halls h ON h.id=w.hall_id
JOIN users u ON u.id=w.trainer_id
LEFT JOIN bookings b ON b.workout_id=w.id
WHERE w.start_at >= NOW() AND w.status="scheduled"
GROUP BY w.id, h.name, u.full_name
ORDER BY w.start_at ASC
LIMIT 5
');
$stmt->execute([$user['id']]);
$upcomingWorkouts = $stmt->fetchAll();

$pageTitle = 'Кабинет клиента';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero">
    <div class="container">
        <h1>Кабинет <span>клиента</span></h1>
        <p>Здесь собраны записи, остаток абонемента, уведомления, тренеры и личные заметки.</p>
    </div>
</section>
<section class="panel">
    <div class="container">
        <div class="grid grid-4">
            <div class="card"><div class="kpi"><strong><?= $activeBookings ?></strong><span>активных записей</span></div></div>
            <div class="card red"><div class="kpi"><strong><?= (int)$balance['visits_left'] ?></strong><span>групповых посещений</span></div></div>
            <div class="card dark"><div class="kpi"><strong><?= (int)$balance['personal_left'] ?></strong><span>персональных занятий</span></div></div>
            <div class="card"><div class="kpi"><strong><?= $unread ?></strong><span>новых уведомлений</span></div></div>
        </div>


        <div class="section-head" style="margin-top:36px">
            <h2>Ближайшее расписание</h2>
            <a class="btn btn-outline" href="<?= h(url('client/schedule.php')) ?>">Все тренировки</a>
        </div>
        <div class="table-wrap" style="margin-bottom:36px">
            <table>
                <thead><tr><th>Тренировка</th><th>Дата</th><th>Тренер</th><th>Зал</th><th>Места</th><th>Оплата</th></tr></thead>
                <tbody>
                <?php foreach ($upcomingWorkouts as $w): ?>
                    <tr>
                        <td><b><?= h($w['title']) ?></b><br><span class="muted"><?= $w['workout_type'] === 'personal' ? 'Персональная' : 'Групповая' ?></span></td>
                        <td><?= h(date('d.m.Y H:i', strtotime($w['start_at']))) ?></td>
                        <td><?= h($w['trainer_name']) ?></td>
                        <td><?= h($w['hall_name']) ?></td>
                        <td><?= (int)$w['busy'] ?>/<?= (int)$w['capacity'] ?></td>
                        <td><?php if ((float)$w['price'] > 0): ?><span class="badge warning">Платное: <?= number_format((float)$w['price'], 0, '.', ' ') ?> ₽</span><?php else: ?><span class="badge success">Бесплатное</span><?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$upcomingWorkouts): ?><tr><td colspan="6">Ближайших тренировок пока нет.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="section-head" style="margin-top:36px">
            <h2>Ближайшие записи</h2>
            <a class="btn btn-red" href="<?= h(url('client/schedule.php')) ?>">Открыть расписание</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Тренировка</th><th>Дата</th><th>Тренер</th><th>Тип</th><th>Статус</th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><?= h($booking['title']) ?></td>
                        <td><?= h(date('d.m.Y H:i', strtotime($booking['start_at']))) ?></td>
                        <td><?= h($booking['trainer']) ?></td>
                        <td><?= $booking['workout_type'] === 'personal' ? 'Персональная' : 'Групповая' ?></td>
                        <td><span class="badge <?= h(booking_status_badge($booking['status'])) ?>"><?= h(status_name($booking['status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$bookings): ?><tr><td colspan="5">Записей пока нет.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
