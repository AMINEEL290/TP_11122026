<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

try {
    $pdo = getDb();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $pseudo = trim($_POST['pseudo'] ?? '');
        $content = trim($_POST['content'] ?? '');
        if ($pseudo === '' || $content === '') {
            flash('error', 'Le pseudonyme et le message sont obligatoires.');
        } elseif (mb_strlen($pseudo) > 50 || mb_strlen($content) > 500) {
            flash('error', 'Le pseudonyme ou le message est trop long.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO messages (pseudo, content) VALUES (:pseudo, :content)');
            $stmt->execute(['pseudo' => $pseudo, 'content' => $content]);
            $_SESSION['chat_pseudo'] = $pseudo;
            redirect(appUrl('chat.php'));
        }
    }

    $messages = $pdo->query('SELECT * FROM messages ORDER BY id DESC LIMIT 30')->fetchAll();
    $messages = array_reverse($messages);
} catch (Throwable $exception) {
    $messages = [];
    $dbError = $exception->getMessage();
}

renderHeader('TP 03 - Chat');
?>
<h1>TP 03 - Mini chat</h1>
<?php if (isset($dbError)): ?>
    <div class="alert error">Base de données indisponible. Importez <code>schema.sql</code> avant d'envoyer des messages.</div>
<?php endif ?>
<div class="grid">
    <section class="panel" style="grid-column:1/-1">
        <div class="chat-box" id="chat-box">
            <?php if (!$messages): ?>
                <p>Aucun message pour le moment.</p>
            <?php else: ?>
                <?php foreach ($messages as $message): ?>
                    <article class="message">
                        <strong><?= e($message['pseudo']) ?></strong>
                        <time><?= e($message['created_at']) ?></time>
                        <p><?= e($message['content']) ?></p>
                    </article>
                <?php endforeach ?>
            <?php endif ?>
        </div>
    </section>
    <section class="panel" style="grid-column:1/-1">
        <form method="post" class="form-grid">
            <div class="field">
                <label for="pseudo">Pseudonyme</label>
                <input id="pseudo" name="pseudo" maxlength="50" required value="<?= e($_SESSION['chat_pseudo'] ?? '') ?>">
            </div>
            <div class="field" style="grid-column: span 2">
                <label for="content">Message</label>
                <input id="content" name="content" maxlength="500" required>
            </div>
            <div><button class="btn" type="submit">Envoyer</button></div>
        </form>
    </section>
</div>
<script>
    const box = document.getElementById('chat-box');
    box.scrollTop = box.scrollHeight;
</script>
<?php renderFooter(); ?>
