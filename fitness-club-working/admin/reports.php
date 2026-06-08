<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('admin');

$month = (string)($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}
$periodStart = $month . '-01';
$periodEnd = date('Y-m-d', strtotime($periodStart . ' +1 month'));

$stmt = db()->prepare('
SELECT DATE(a.marked_at) day, COUNT(*) visits
FROM attendance a
WHERE a.marked_at >= ? AND a.marked_at < ?
GROUP BY DATE(a.marked_at)
ORDER BY day DESC');
$stmt->execute([$periodStart, $periodEnd]);
$attendance = $stmt->fetchAll();

$stmt = db()->prepare('
SELECT DATE(created_at) day, payment_type, SUM(amount) total, COUNT(*) cnt
FROM payments
WHERE status="paid" AND created_at >= ? AND created_at < ?
GROUP BY DATE(created_at), payment_type
ORDER BY day DESC');
$stmt->execute([$periodStart, $periodEnd]);
$sales = $stmt->fetchAll();

$trainerLoad = db()->query('
SELECT u.full_name trainer, COUNT(DISTINCT w.id) workouts_count, COUNT(b.id) bookings_count, COALESCE(ROUND(AVG(r.rating),1),0) rating
FROM users u
LEFT JOIN workouts w ON w.trainer_id=u.id
LEFT JOIN bookings b ON b.workout_id=w.id AND b.status IN ("confirmed","visited")
LEFT JOIN reviews r ON r.trainer_id=u.id
WHERE u.role="trainer"
GROUP BY u.id
ORDER BY workouts_count DESC')->fetchAll();

$clients = db()->query('
SELECT u.full_name client, u.email,
       COUNT(DISTINCT b.id) bookings_count,
       COUNT(DISTINCT a.id) visits_count,
       COALESCE(SUM(p.visits_left),0) visits_left,
       COALESCE(SUM(p.personal_left),0) personal_left
FROM users u
LEFT JOIN bookings b ON b.user_id=u.id
LEFT JOIN attendance a ON a.client_id=u.id
LEFT JOIN subscriptions p ON p.user_id=u.id AND p.status="active"
WHERE u.role="client"
GROUP BY u.id
ORDER BY u.full_name')->fetchAll();

$pageTitle = 'Отчеты администратора';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Отчеты <span>администратора</span></h1><p>Посещаемость, продажи, загрузка тренеров и сводка по клиентам.</p></div></section>
<section class="panel"><div class="container">
    <div class="card" style="margin-bottom:24px">
        <form class="form" method="get">
            <label>Месяц отчета
                <input type="month" name="month" value="<?= h($month) ?>" required>
            </label>
            <button class="btn btn-red" type="submit">Сформировать отчет</button>
        </form>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <h2>Посещаемость за <?= h(date('m.Y', strtotime($periodStart))) ?></h2>
            <div class="table-wrap" style="box-shadow:none"><table><thead><tr><th>Дата</th><th>Посещений</th></tr></thead><tbody>
            <?php foreach ($attendance as $r): ?><tr><td><?= h(date('d.m.Y', strtotime($r['day']))) ?></td><td><?= (int)$r['visits'] ?></td></tr><?php endforeach; ?>
            <?php if (!$attendance): ?><tr><td colspan="2">Нет данных.</td></tr><?php endif; ?>
            </tbody></table></div>
        </div>
        <div class="card red">
            <h2>Продажи за <?= h(date('m.Y', strtotime($periodStart))) ?></h2>
            <div class="table-wrap" style="box-shadow:none;color:#090909"><table><thead><tr><th>Дата</th><th>Тип</th><th>Кол-во</th><th>Сумма</th></tr></thead><tbody>
            <?php foreach ($sales as $r): ?><tr><td><?= h(date('d.m.Y', strtotime($r['day']))) ?></td><td><?= $r['payment_type']==='subscription'?'Абонементы':'Персональные' ?></td><td><?= (int)$r['cnt'] ?></td><td><?= number_format((float)$r['total'],0,'.',' ') ?> ₽</td></tr><?php endforeach; ?>
            <?php if (!$sales): ?><tr><td colspan="4">Нет данных.</td></tr><?php endif; ?>
            </tbody></table></div>
        </div>
    </div>

    <div class="section-head" style="margin-top:36px"><h2>Загрузка тренеров</h2></div>
    <div class="table-wrap"><table><thead><tr><th>Тренер</th><th>Тренировок</th><th>Подтвержденных записей</th><th>Рейтинг</th></tr></thead><tbody>
    <?php foreach ($trainerLoad as $r): ?><tr><td><?= h($r['trainer']) ?></td><td><?= (int)$r['workouts_count'] ?></td><td><?= (int)$r['bookings_count'] ?></td><td><?= h((string)$r['rating']) ?> ★</td></tr><?php endforeach; ?>
    </tbody></table></div>

    <div class="section-head" style="margin-top:36px"><h2>Отчет по клиентам</h2></div>
    <div class="table-wrap"><table><thead><tr><th>Клиент</th><th>Email</th><th>Записей</th><th>Посещений</th><th>Остаток групповых</th><th>Остаток персональных</th></tr></thead><tbody>
    <?php foreach ($clients as $r): ?><tr><td><?= h($r['client']) ?></td><td><?= h($r['email']) ?></td><td><?= (int)$r['bookings_count'] ?></td><td><?= (int)$r['visits_count'] ?></td><td><?= (int)$r['visits_left'] ?></td><td><?= (int)$r['personal_left'] ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
