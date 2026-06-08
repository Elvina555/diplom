<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('admin');

$cards = [];
$cards['users'] = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$cards['workouts'] = (int)db()->query('SELECT COUNT(*) FROM workouts WHERE start_at >= NOW() AND status="scheduled"')->fetchColumn();
$cards['sales'] = (float)db()->query('SELECT COALESCE(SUM(amount),0) FROM payments WHERE status="paid"')->fetchColumn();
$cards['visits'] = (int)db()->query('SELECT COUNT(*) FROM attendance WHERE visited=1')->fetchColumn();

$stmt = db()->query('
SELECT l.*, u.full_name
FROM user_logs l
LEFT JOIN users u ON u.id=l.user_id
ORDER BY l.created_at DESC
LIMIT 10');
$logs = $stmt->fetchAll();

$pageTitle = 'Административная панель';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Админ <span>панель</span></h1><p>Управление пользователями, расписанием и отчетами фитнес-клуба.</p></div></section>
<section class="panel"><div class="container">
    <div class="grid grid-4">
        <div class="card"><div class="kpi"><strong><?= $cards['users'] ?></strong><span>пользователей</span></div></div>
        <div class="card red"><div class="kpi"><strong><?= $cards['workouts'] ?></strong><span>тренировок</span></div></div>
        <div class="card dark"><div class="kpi"><strong><?= number_format($cards['sales'], 0, '.', ' ') ?></strong><span>₽ продаж</span></div></div>
        <div class="card"><div class="kpi"><strong><?= $cards['visits'] ?></strong><span>посещений</span></div></div>
    </div>
    <div class="section-head" style="margin-top:36px"><h2>Журнал действий</h2></div>
    <div class="table-wrap"><table><thead><tr><th>Пользователь</th><th>Действие</th><th>IP</th><th>Дата</th></tr></thead><tbody>
    <?php foreach ($logs as $log): ?><tr><td><?= h($log['full_name'] ?? 'Система') ?></td><td><?= h($log['action']) ?></td><td><?= h($log['ip_address']) ?></td><td><?= h(date('d.m.Y H:i', strtotime($log['created_at']))) ?></td></tr><?php endforeach; ?>
    <?php if (!$logs): ?><tr><td colspan="4">Действий пока нет.</td></tr><?php endif; ?>
    </tbody></table></div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
