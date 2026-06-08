<?php
require_once __DIR__ . '/../includes/config.php';
$user = require_role('client');

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'add') {
        $stmt = db()->prepare('INSERT INTO client_notes (client_id, title, note) VALUES (?, ?, ?)');
        $stmt->execute([$user['id'], trim($_POST['title'] ?? 'Заметка'), trim($_POST['note'] ?? '')]);
        set_flash('success', 'Заметка создана.');
    } elseif ($action === 'update') {
        $stmt = db()->prepare('UPDATE client_notes SET title=?, note=? WHERE id=? AND client_id=?');
        $stmt->execute([trim($_POST['title'] ?? ''), trim($_POST['note'] ?? ''), (int)$_POST['note_id'], $user['id']]);
        set_flash('success', 'Заметка обновлена.');
    } elseif ($action === 'delete') {
        $stmt = db()->prepare('DELETE FROM client_notes WHERE id=? AND client_id=?');
        $stmt->execute([(int)$_POST['note_id'], $user['id']]);
        set_flash('success', 'Заметка удалена.');
    }
    redirect('client/notes.php');
}

$stmt = db()->prepare('SELECT * FROM client_notes WHERE client_id=? ORDER BY updated_at DESC, created_at DESC');
$stmt->execute([$user['id']]);
$notes = $stmt->fetchAll();

$pageTitle = 'Личные заметки';
require __DIR__ . '/../includes/header.php';
?>
<section class="page-hero"><div class="container"><h1>Личные <span>заметки</span></h1><p>Клиент может создавать, редактировать и удалять собственные заметки.</p></div></section>
<section class="panel">
    <div class="container grid grid-2">
        <div class="card">
            <h2>Новая заметка</h2>
            <form class="form" method="post">
                <input type="hidden" name="action" value="add">
                <label>Заголовок<input name="title" required></label>
                <label>Текст<textarea name="note" required></textarea></label>
                <button class="btn btn-red" type="submit">Сохранить</button>
            </form>
        </div>
        <div class="card">
            <h2>Список заметок</h2>
            <p class="muted">Новые заметки добавляются ниже отдельными пунктами списка.</p>
            <div class="list notes-list">
                <?php foreach ($notes as $note): ?>
                <div class="list-item note-item">
                    <form class="form" method="post">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="note_id" value="<?= (int)$note['id'] ?>">
                        <label>Заголовок<input name="title" value="<?= h($note['title']) ?>" required></label>
                        <label>Текст<textarea name="note" required><?= h($note['note']) ?></textarea></label>
                        <div class="actions">
                            <button class="btn btn-red btn-small" type="submit">Обновить</button>
                        </div>
                    </form>
                    <form method="post" class="note-delete">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="note_id" value="<?= (int)$note['id'] ?>">
                        <button class="btn btn-outline btn-small" data-confirm="Удалить заметку?" type="submit">Удалить</button>
                    </form>
                </div>
                <?php endforeach; ?>
                <?php if (!$notes): ?><div class="card">Заметок пока нет.</div><?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
