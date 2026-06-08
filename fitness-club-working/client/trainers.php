<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('client');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    $trainerId = (int)($_POST['trainer_id'] ?? 0);
    $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $comment = trim((string)($_POST['comment'] ?? ''));

    $stmt = db()->prepare('SELECT id FROM users WHERE id=? AND role="trainer" AND status="active" LIMIT 1');
    $stmt->execute([$trainerId]);
    if (!$stmt->fetch()) {
        set_flash('error', 'Выберите действующего тренера.');
    } else {
        $stmt = db()->prepare('INSERT INTO reviews (client_id, trainer_id, rating, comment) VALUES (?, ?, ?, ?)');
        $stmt->execute([$user['id'], $trainerId, $rating, $comment]);
        log_action((int)$user['id'], 'Оставлен отзыв тренеру');
        set_flash('success', 'Отзыв добавлен.');
    }
    redirect('client/trainers.php');
}

$trainers = db()->query('
SELECT u.id, u.full_name, u.email, u.phone, COALESCE(ROUND(AVG(r.rating),1),0) avg_rating, COUNT(r.id) reviews_count
FROM users u
LEFT JOIN reviews r ON r.trainer_id=u.id
WHERE u.role="trainer" AND u.status="active"
GROUP BY u.id
ORDER BY avg_rating DESC, u.full_name
')->fetchAll();

$pageTitle = 'Тренеры и отзывы';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Рейтинг <span>тренеров</span></h1><p>Просмотр рейтинга тренеров и создание отзыва клиентом.</p></div></section>
<section class="panel">
    <div class="container grid grid-2">
        <?php foreach ($trainers as $trainer): ?>
        <div class="card">
            <h2><?= h($trainer['full_name']) ?></h2>
            <p><?= h($trainer['email']) ?> · <?= h($trainer['phone']) ?></p>
            <div class="kpi"><strong><?= h((string)$trainer['avg_rating']) ?> ★</strong><span><?= (int)$trainer['reviews_count'] ?> отзывов</span></div>
            <form class="form" method="post" style="margin-top:18px">
                <input type="hidden" name="action" value="review">
                <input type="hidden" name="trainer_id" value="<?= (int)$trainer['id'] ?>">
                <div class="form-row">
                    <label>Оценка
                        <select name="rating">
                            <option value="5">5 — отлично</option>
                            <option value="4">4 — хорошо</option>
                            <option value="3">3 — нормально</option>
                            <option value="2">2 — плохо</option>
                            <option value="1">1 — очень плохо</option>
                        </select>
                    </label>
                </div>
                <label>Комментарий
                    <textarea name="comment" placeholder="Ваш отзыв"></textarea>
                </label>
                <button class="btn btn-red" type="submit">Оставить отзыв</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
