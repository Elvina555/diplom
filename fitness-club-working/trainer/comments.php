<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('trainer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientId = (int)($_POST['client_id'] ?? 0);
    $workoutId = (int)($_POST['workout_id'] ?? 0);
    $comment = trim((string)($_POST['comment'] ?? ''));
    $recommendation = trim((string)($_POST['recommendation'] ?? ''));

    $stmt = db()->prepare('
        SELECT DISTINCT c.id
        FROM bookings b
        JOIN users c ON c.id=b.user_id
        JOIN workouts w ON w.id=b.workout_id
        WHERE w.trainer_id=? AND c.id=?
        LIMIT 1');
    $stmt->execute([$user['id'], $clientId]);

    if (!$stmt->fetch()) {
        set_flash('error', 'Выберите клиента из своего списка.');
    } elseif ($comment === '') {
        set_flash('error', 'Введите комментарий по клиенту.');
    } else {
        $stmt = db()->prepare('INSERT INTO trainer_client_comments (trainer_id, client_id, workout_id, comment, recommendation) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            $user['id'],
            $clientId,
            $workoutId > 0 ? $workoutId : null,
            $comment,
            $recommendation,
        ]);
        log_action((int)$user['id'], 'Добавлена заметка по клиенту');
        set_flash('success', 'Комментарий по клиенту сохранен.');
    }
    redirect('trainer/comments.php');
}

$stmt = db()->prepare('
SELECT DISTINCT c.id, c.full_name
FROM bookings b
JOIN users c ON c.id=b.user_id
JOIN workouts w ON w.id=b.workout_id
WHERE w.trainer_id=?
ORDER BY c.full_name');
$stmt->execute([$user['id']]);
$clients = $stmt->fetchAll();

$stmt = db()->prepare('SELECT id, title, start_at FROM workouts WHERE trainer_id=? ORDER BY start_at DESC');
$stmt->execute([$user['id']]);
$workouts = $stmt->fetchAll();

$stmt = db()->prepare('
SELECT tcc.*, c.full_name client_name, w.title workout_title
FROM trainer_client_comments tcc
JOIN users c ON c.id=tcc.client_id
LEFT JOIN workouts w ON w.id=tcc.workout_id
WHERE tcc.trainer_id=?
ORDER BY tcc.created_at DESC');
$stmt->execute([$user['id']]);
$comments = $stmt->fetchAll();

$pageTitle = 'Комментарии тренера';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Комментарии <span>по клиенту</span></h1><p>История посещений, рекомендации и рабочие заметки тренера.</p></div></section>
<section class="panel"><div class="container grid grid-2">
    <div class="card">
        <h2>Добавить комментарий</h2>
        <form class="form" method="post">
            <label>Клиент<select name="client_id" required><?php foreach ($clients as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h($c['full_name']) ?></option><?php endforeach; ?></select></label>
            <label>Тренировка<select name="workout_id"><option value="">Без привязки</option><?php foreach ($workouts as $w): ?><option value="<?= (int)$w['id'] ?>"><?= h($w['title']) ?> — <?= h(date('d.m.Y', strtotime($w['start_at']))) ?></option><?php endforeach; ?></select></label>
            <label>Комментарий<textarea name="comment" required></textarea></label>
            <label>Рекомендация<textarea name="recommendation"></textarea></label>
            <button class="btn btn-red" type="submit">Сохранить</button>
        </form>
    </div>
    <div class="list">
        <?php foreach ($comments as $c): ?>
        <div class="card">
            <h3><?= h($c['client_name']) ?></h3>
            <p><b>Тренировка:</b> <?= h($c['workout_title'] ?? 'без привязки') ?></p>
            <p><?= h($c['comment']) ?></p>
            <?php if ($c['recommendation']): ?><p class="muted"><b>Рекомендация:</b> <?= h($c['recommendation']) ?></p><?php endif; ?>
            <small><?= h(date('d.m.Y H:i', strtotime($c['created_at']))) ?></small>
        </div>
        <?php endforeach; ?>
        <?php if (!$comments): ?><div class="card">Комментариев пока нет.</div><?php endif; ?>
    </div>
</div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
