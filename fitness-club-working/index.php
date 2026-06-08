<?php
require_once __DIR__ . '/includes/config.php';

$upcomingWorkouts = db()->query('
SELECT w.*, h.name hall_name, u.full_name trainer_name,
       COUNT(CASE WHEN b.status IN ("pending","confirmed","visited") THEN 1 END) busy
FROM workouts w
JOIN halls h ON h.id=w.hall_id
JOIN users u ON u.id=w.trainer_id
LEFT JOIN bookings b ON b.workout_id=w.id
WHERE w.start_at >= NOW() AND w.status="scheduled"
GROUP BY w.id, h.name, u.full_name
ORDER BY w.start_at ASC
LIMIT 6
')->fetchAll();

$pageTitle = 'DriveFit — фитнес-клуб и тренировки';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-inner">
        <div>
            <span class="eyebrow">Фитнес-клуб • тренировки • клубные карты</span>
            <h1>Тренируйся<br>в <span>DriveFit</span></h1>
            <p>Современный фитнес-клуб для силы, здоровья и энергии. Выбирайте групповые занятия, персональные тренировки с тренером и удобные клубные карты под свой график.</p>
            <div class="hero-actions">
                <a class="btn btn-red" href="<?= h(url('register.php')) ?>">Стать клиентом</a>
                <a class="btn btn-white" href="<?= h(url('login.php')) ?>">Войти в кабинет</a>
            </div>
        </div>
        <div class="hero-card">
            <h3>Что вас ждет</h3>
            <div class="metric"><strong>01</strong><span>Групповые и персональные тренировки</span></div>
            <div class="metric"><strong>02</strong><span>Клубные карты на месяц, квартал и год</span></div>
            <div class="metric"><strong>03</strong><span>Удобная запись на занятия через личный кабинет</span></div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <h2>Тренировки для любой цели</h2>
            <p>Подберите формат под себя: похудение, набор мышечной массы, выносливость, растяжка или поддержание формы.</p>
        </div>
        <div class="grid grid-3">
            <div class="card">
                <h3>Силовые тренировки</h3>
                <p>Занятия для развития мышц, укрепления тела и улучшения физической формы. Подходят новичкам и опытным клиентам.</p>
            </div>
            <div class="card dark">
                <h3>Групповые программы</h3>
                <p>Функциональный тренинг, кардио, растяжка и занятия в мини-группах с поддержкой тренера и мотивацией команды.</p>
            </div>
            <div class="card red">
                <h3>Персональный тренер</h3>
                <p>Индивидуальный план тренировок, контроль техники, рекомендации и помощь в достижении личной цели.</p>
            </div>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head">
            <h2>Ближайшее расписание</h2>
            <p>На главной странице сразу видно, какие тренировки проходят, кто тренер, в каком зале занятие и платное оно или бесплатное.</p>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Тренировка</th><th>Дата и время</th><th>Тренер</th><th>Зал</th><th>Места</th><th>Оплата</th></tr>
                </thead>
                <tbody>
                <?php foreach ($upcomingWorkouts as $w): ?>
                    <tr>
                        <td>
                            <b><?= h($w['title']) ?></b><br>
                            <span class="muted"><?= $w['workout_type'] === 'personal' ? 'Персональная' : 'Групповая' ?></span>
                        </td>
                        <td><?= h(date('d.m.Y H:i', strtotime($w['start_at']))) ?></td>
                        <td><?= h($w['trainer_name']) ?></td>
                        <td><?= h($w['hall_name']) ?></td>
                        <td><?= (int)$w['busy'] ?>/<?= (int)$w['capacity'] ?></td>
                        <td>
                            <?php if ((float)$w['price'] > 0): ?>
                                <span class="badge warning">Платное: <?= number_format((float)$w['price'], 0, '.', ' ') ?> ₽</span>
                            <?php else: ?>
                                <span class="badge success">Бесплатное</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$upcomingWorkouts): ?><tr><td colspan="6">Ближайших тренировок пока нет.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head">
            <h2>Клубные карты</h2>
            <p>Выберите абонемент, который подходит по сроку и формату занятий. После регистрации карту можно оформить в личном кабинете.</p>
        </div>
        <div class="grid grid-4">
            <div class="card">
                <div class="kpi"><strong>1</strong><span>месяц</span></div>
                <p>Хороший вариант, чтобы познакомиться с клубом и попробовать разные тренировки.</p>
            </div>
            <div class="card">
                <div class="kpi"><strong>3</strong><span>месяца</span></div>
                <p>Оптимальный срок для видимого результата и стабильного тренировочного режима.</p>
            </div>
            <div class="card dark">
                <div class="kpi"><strong>12</strong><span>месяцев</span></div>
                <p>Максимальная выгода для тех, кто хочет заниматься регулярно весь год.</p>
            </div>
            <div class="card red">
                <div class="kpi"><strong>VIP</strong><span>карта</span></div>
                <p>Расширенные возможности, приоритетная запись и персональный подход.</p>
            </div>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container grid grid-4">
        <div class="card"><div class="kpi"><strong>✓</strong><span>Запись онлайн</span></div><p>Выбирайте удобное занятие и записывайтесь через кабинет.</p></div>
        <div class="card"><div class="kpi"><strong>★</strong><span>Тренеры</span></div><p>Опытные специалисты помогают тренироваться безопасно.</p></div>
        <div class="card"><div class="kpi"><strong>₽</strong><span>Абонементы</span></div><p>Покупайте и продлевайте клубные карты без лишних действий.</p></div>
        <div class="card"><div class="kpi"><strong>↗</strong><span>Прогресс</span></div><p>Следите за посещениями, занятиями и рекомендациями.</p></div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
