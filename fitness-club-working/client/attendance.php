<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('client');

$stmt = db()->prepare('
SELECT a.*, w.title, w.start_at, u.full_name trainer
FROM attendance a
JOIN workouts w ON w.id=a.workout_id
JOIN users u ON u.id=w.trainer_id
WHERE a.client_id=?
ORDER BY a.marked_at DESC
');
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

$pageTitle = 'История посещений';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>История <span>посещений</span></h1></div></section>
<section class="panel"><div class="container"><div class="table-wrap"><table><thead><tr><th>Тренировка</th><th>Дата</th><th>Тренер</th><th>Отмечено</th></tr></thead><tbody>
<?php foreach ($items as $item): ?><tr><td><?= h($item['title']) ?></td><td><?= h(date('d.m.Y H:i', strtotime($item['start_at']))) ?></td><td><?= h($item['trainer']) ?></td><td><?= h(date('d.m.Y H:i', strtotime($item['marked_at']))) ?></td></tr><?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="4">Посещений пока нет.</td></tr><?php endif; ?>
</tbody></table></div></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
