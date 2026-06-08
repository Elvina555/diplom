<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('client');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'buy') {
    $planId = (int)($_POST['plan_id'] ?? 0);
    $paymentConfirmed = ($_POST['payment_confirmed'] ?? '') === '1';
    [$cardErrors, $cardNumber, $cardHolder, $cardExpiry, $cardCvv] = validate_card_data(
        (string)($_POST['card_number'] ?? ''),
        (string)($_POST['card_holder'] ?? ''),
        (string)($_POST['card_expiry'] ?? ''),
        (string)($_POST['card_cvv'] ?? '')
    );

    if (!$paymentConfirmed) {
        set_flash('error', 'Для покупки нужно подтвердить учебную оплату.');
        redirect('client/subscription.php');
    }

    if ($cardErrors) {
        set_flash('error', implode(' ', $cardErrors));
        redirect('client/subscription.php');
    }

    $stmt = db()->prepare('SELECT * FROM subscription_plans WHERE id=? AND is_active=1');
    $stmt->execute([$planId]);
    $plan = $stmt->fetch();

    if ($plan) {
        db()->beginTransaction();
        try {
            $stmt = db()->prepare('INSERT INTO subscriptions (user_id, plan_id, amount, starts_at, expires_at, visits_total, visits_left, personal_total, personal_left) VALUES (?, ?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? DAY), ?, ?, ?, ?)');
            $stmt->execute([
                $user['id'],
                $plan['id'],
                $plan['price'],
                $plan['duration_days'],
                $plan['visits_count'],
                $plan['visits_count'],
                $plan['personal_sessions_count'],
                $plan['personal_sessions_count'],
            ]);
            $purchaseId = (int)db()->lastInsertId();
            $stmt = db()->prepare('INSERT INTO payments (user_id, subscription_id, amount, payment_type) VALUES (?, ?, ?, ?)');
            $stmt->execute([$user['id'], $purchaseId, $plan['price'], $plan['plan_type']]);
            $lastFour = substr($cardNumber, -4);
            create_notification((int)$user['id'], 'Оплата подтверждена', 'Оплата картой ' . $cardHolder . ' **** ' . $lastFour . ' прошла успешно. Вы приобрели "' . $plan['name'] . '".', 'payment');
            log_action((int)$user['id'], 'Покупка абонемента: ' . $plan['name']);
            db()->commit();
            set_flash('success', 'Оплата подтверждена. Абонемент оформлен. Данные карты не сохраняются в системе.');
        } catch (Throwable) {
            db()->rollBack();
            set_flash('error', 'Не удалось оформить покупку.');
        }
    } else {
        set_flash('error', 'Выбранный абонемент не найден.');
    }
    redirect('client/subscription.php');
}

$plans = db()->query('SELECT * FROM subscription_plans WHERE is_active=1 ORDER BY plan_type, price')->fetchAll();

$stmt = db()->prepare('SELECT p.*, sp.name plan_name, sp.plan_type FROM subscriptions p JOIN subscription_plans sp ON sp.id=p.plan_id WHERE p.user_id=? ORDER BY p.created_at DESC');
$stmt->execute([$user['id']]);
$subscriptions = $stmt->fetchAll();

$pageTitle = 'Покупка абонемента';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Покупки и <span>абонементы</span></h1><p>Покупка клубных карт и персональных тренировок, контроль сроков и остатков посещений.</p></div></section>
<section class="panel">
    <div class="container">
        <div class="grid grid-3">
            <?php foreach ($plans as $plan): ?>
            <div class="card <?= $plan['plan_type'] === 'personal_training' ? 'dark' : '' ?>">
                <span class="badge <?= $plan['plan_type'] === 'personal_training' ? 'red' : 'dark' ?>"><?= $plan['plan_type'] === 'personal_training' ? 'Персональные' : 'Абонемент' ?></span>
                <h2><?= h($plan['name']) ?></h2>
                <p><?= h($plan['description']) ?></p>
                <div class="price"><?= number_format((float)$plan['price'], 0, '.', ' ') ?> ₽</div>
                <p><?= (int)$plan['duration_days'] ?> дней · <?= (int)$plan['visits_count'] ?> групповых · <?= (int)$plan['personal_sessions_count'] ?> персональных</p>
                <form method="post" class="payment-form form" style="margin-top:16px" novalidate>
                    <input type="hidden" name="action" value="buy">
                    <input type="hidden" name="plan_id" value="<?= (int)$plan['id'] ?>">
                    <label for="holder-<?= (int)$plan['id'] ?>">Держатель карты
                        <input id="holder-<?= (int)$plan['id'] ?>" type="text" name="card_holder" autocomplete="cc-name" placeholder="IVAN IVANOV" required>
                    </label>
                    <label for="card-<?= (int)$plan['id'] ?>">Номер карты
                        <input
                            id="card-<?= (int)$plan['id'] ?>"
                            type="text"
                            name="card_number"
                            inputmode="numeric"
                            autocomplete="cc-number"
                            placeholder="0000 1111 2222 3333"
                            minlength="12"
                            maxlength="23"
                            required
                        >
                    </label>
                    <div class="form-row">
                        <label for="expiry-<?= (int)$plan['id'] ?>">Срок действия
                            <input id="expiry-<?= (int)$plan['id'] ?>" type="text" name="card_expiry" inputmode="numeric" autocomplete="cc-exp" placeholder="12/30" maxlength="7" required>
                        </label>
                        <label for="cvv-<?= (int)$plan['id'] ?>">CVV/CVC
                            <input id="cvv-<?= (int)$plan['id'] ?>" type="password" name="card_cvv" inputmode="numeric" autocomplete="cc-csc" placeholder="123" minlength="3" maxlength="4" required>
                        </label>
                    </div>
                    <label style="display:flex; gap:10px; align-items:flex-start; margin:12px 0 14px; font-size:14px; line-height:1.35">
                        <input type="checkbox" name="payment_confirmed" value="1" required style="width:auto; margin-top:3px">
                        <span>Подтверждаю учебную оплату. Данные карты используются только для проверки формы и не сохраняются.</span>
                    </label>
                    <button class="btn btn-red" type="submit">Подтвердить оплату</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="section-head" style="margin-top:36px"><h2>Мои покупки</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Пакет</th><th>Срок</th><th>Групповые</th><th>Персональные</th><th>Статус</th></tr></thead>
                <tbody>
                    <?php foreach ($subscriptions as $p): ?>
                    <tr>
                        <td><?= h($p['plan_name']) ?></td>
                        <td><?= h(date('d.m.Y', strtotime($p['starts_at']))) ?> — <?= h(date('d.m.Y', strtotime($p['expires_at']))) ?></td>
                        <td><?= (int)$p['visits_left'] ?> / <?= (int)$p['visits_total'] ?></td>
                        <td><?= (int)$p['personal_left'] ?> / <?= (int)$p['personal_total'] ?></td>
                        <td><span class="badge <?= h(booking_status_badge($p['status'])) ?>"><?= h(status_name($p['status'])) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$subscriptions): ?><tr><td colspan="5">Покупок пока нет.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
