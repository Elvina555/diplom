<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('client');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?');
    $stmt->execute([$user['id']]);
    set_flash('success', 'Уведомления отмечены как прочитанные.');
    redirect('client/notifications.php');
}

$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC');
$stmt->execute([$user['id']]);
$items = $stmt->fetchAll();

$pageTitle = 'Уведомления';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Уведомления</h1><p>Сообщения о записи, изменениях расписания, покупках и системных событиях.</p></div></section>
<section class="panel">
    <div class="container">
        <form method="post" style="margin-bottom:18px"><button class="btn btn-red" type="submit">Отметить все как прочитанные</button></form>
        <div class="list">
            <?php foreach ($items as $n): ?>
            <div class="list-item">
                <div>
                    <b><?= h($n['title']) ?></b>
                    <p class="muted"><?= h($n['message']) ?></p>
                    <small><?= h(date('d.m.Y H:i', strtotime($n['created_at']))) ?></small>
                </div>
                <span class="badge <?= $n['is_read'] ? 'success' : 'red' ?>"><?= $n['is_read'] ? 'Прочитано' : 'Новое' ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (!$items): ?><div class="card">Уведомлений пока нет.</div><?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
