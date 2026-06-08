<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('trainer');

$stmt = db()->prepare('SELECT COUNT(*) FROM workouts WHERE trainer_id=? AND start_at >= NOW() AND status="scheduled"');
$stmt->execute([$user['id']]);
$workoutsCount = (int)$stmt->fetchColumn();

$stmt = db()->prepare('SELECT COUNT(*) FROM bookings b JOIN workouts w ON w.id=b.workout_id WHERE w.trainer_id=? AND b.status="pending"');
$stmt->execute([$user['id']]);
$pendingCount = (int)$stmt->fetchColumn();

$stmt = db()->prepare('SELECT ROUND(AVG(rating),1) FROM reviews WHERE trainer_id=?');
$stmt->execute([$user['id']]);
$rating = $stmt->fetchColumn() ?: 0;

$stmt = db()->prepare('
SELECT w.title, w.start_at, h.name hall_name, COUNT(b.id) booking_count
FROM workouts w
JOIN halls h ON h.id=w.hall_id
LEFT JOIN bookings b ON b.workout_id=w.id AND b.status IN ("pending","confirmed")
WHERE w.trainer_id=? AND w.start_at >= NOW()
GROUP BY w.id
ORDER BY w.start_at ASC
LIMIT 6');
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

$pageTitle = 'Кабинет тренера';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Кабинет <span>тренера</span></h1><p>Управление тренировками, записями клиентов и рекомендациями.</p></div></section>
<section class="panel"><div class="container">
    <div class="grid grid-3">
        <div class="card"><div class="kpi"><strong><?= $workoutsCount ?></strong><span>будущих тренировок</span></div></div>
        <div class="card red"><div class="kpi"><strong><?= $pendingCount ?></strong><span>заявок на подтверждение</span></div></div>
        <div class="card dark"><div class="kpi"><strong><?= h((string)$rating) ?> ★</strong><span>рейтинг</span></div></div>
    </div>
    <div class="section-head" style="margin-top:36px"><h2>Мое расписание</h2><a class="btn btn-red" href="<?= h(url('trainer/workouts.php')) ?>">Создать тренировку</a></div>
    <div class="table-wrap"><table><thead><tr><th>Тренировка</th><th>Дата</th><th>Зал</th><th>Записей</th></tr></thead><tbody>
    <?php foreach ($items as $i): ?><tr><td><?= h($i['title']) ?></td><td><?= h(date('d.m.Y H:i', strtotime($i['start_at']))) ?></td><td><?= h($i['hall_name']) ?></td><td><?= (int)$i['booking_count'] ?></td></tr><?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="4">Тренировок пока нет.</td></tr><?php endif; ?>
    </tbody></table></div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
