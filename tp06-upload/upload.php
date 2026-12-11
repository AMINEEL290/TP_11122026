<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

try {
    $pdo = getDb();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $codes = [
                UPLOAD_ERR_INI_SIZE => 'Le fichier dépasse la taille autorisée par PHP.',
                UPLOAD_ERR_FORM_SIZE => 'Le fichier dépasse la taille autorisée par le formulaire.',
                UPLOAD_ERR_PARTIAL => 'Le fichier n’a été téléversé que partiellement.',
                UPLOAD_ERR_NO_FILE => 'Aucun fichier sélectionné.',
                UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire PHP absent.',
                UPLOAD_ERR_CANT_WRITE => 'Erreur d’écriture sur le serveur.',
            ];
            flash('error', $codes[$_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE] ?? 'Erreur inconnue pendant le téléversement.');
        } else {
            $file = $_FILES['file'];
            $allowed = [
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'gif' => 'image/gif',
                'pdf' => 'application/pdf',
                'txt' => 'text/plain',
            ];
            $originalName = basename($file['name']);
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            if (!isset($allowed[$extension]) || $allowed[$extension] !== $mime) {
                flash('error', 'Extension ou type MIME non autorisé.');
            } elseif ($file['size'] > 5 * 1024 * 1024) {
                flash('error', 'Le fichier ne doit pas dépasser 5 Mo.');
            } else {
                $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
                if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $storedName)) {
                    flash('error', 'Impossible d’enregistrer le fichier sur le serveur.');
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO uploads (original_name, stored_name, mime_type, file_size) VALUES (:original_name, :stored_name, :mime_type, :file_size)'
                    );
                    $stmt->execute([
                        'original_name' => $originalName,
                        'stored_name' => $storedName,
                        'mime_type' => $mime,
                        'file_size' => $file['size'],
                    ]);
                    flash('success', 'Fichier téléversé avec succès.');
                }
            }
        }
        redirect(appUrl('upload.php'));
    }

    if (isset($_GET['delete'])) {
        $id = (int) $_GET['delete'];
        $stmt = $pdo->prepare('SELECT stored_name FROM uploads WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $file = $stmt->fetch();
        if ($file) {
            $path = $uploadDir . '/' . basename($file['stored_name']);
            if (is_file($path)) unlink($path);
            $delete = $pdo->prepare('DELETE FROM uploads WHERE id = :id');
            $delete->execute(['id' => $id]);
            flash('success', 'Fichier supprimé.');
        }
        redirect(appUrl('upload.php'));
    }

    $files = $pdo->query('SELECT * FROM uploads ORDER BY id DESC')->fetchAll();
} catch (Throwable $exception) {
    $files = [];
    $dbError = $exception->getMessage();
}

renderHeader('TP 06 - Upload');
?>
<h1>TP 06 - Téléversement de fichiers</h1>
<section class="panel" style="max-width:650px">
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="MAX_FILE_SIZE" value="5242880">
        <div class="field">
            <label for="file">Sélectionner un fichier</label>
            <input id="file" name="file" type="file" accept=".jpg,.jpeg,.png,.gif,.pdf,.txt" required>
            <small>Formats : JPG, PNG, GIF, PDF, TXT — taille maximale : 5 Mo.</small>
        </div>
        <button class="btn" type="submit">Téléverser</button>
    </form>
</section>

<?php if (isset($dbError)): ?>
    <div class="alert error">Base de données indisponible. Importez <code>schema.sql</code> puis vérifiez <code>config.php</code>.</div>
<?php elseif (!$files): ?>
    <div class="panel">Aucun fichier importé.</div>
<?php else: ?>
    <div class="upload-grid">
        <?php foreach ($files as $file): ?>
            <?php $isImage = str_starts_with($file['mime_type'], 'image/'); ?>
            <article class="upload-item">
                <?php if ($isImage): ?>
                    <img src="<?= e(appUrl('uploads/' . basename($file['stored_name']))) ?>" alt="<?= e($file['original_name']) ?>">
                <?php else: ?>
                    <div style="height:150px;display:grid;place-items:center;background:#edf3fb;border-radius:6px;font-weight:800">
                        <?= e(strtoupper(pathinfo($file['original_name'], PATHINFO_EXTENSION))) ?>
                    </div>
                <?php endif ?>
                <p><strong><?= e($file['original_name']) ?></strong></p>
                <p><?= number_format($file['file_size'] / 1024, 1, ',', ' ') ?> Ko</p>
                <div class="actions">
                    <a class="btn small" href="<?= e(appUrl('uploads/' . basename($file['stored_name']))) ?>" target="_blank">Ouvrir</a>
                    <a class="btn small danger" href="?delete=<?= (int) $file['id'] ?>" onclick="return confirm('Supprimer ce fichier ?')">Supprimer</a>
                </div>
            </article>
        <?php endforeach ?>
    </div>
<?php endif ?>
<?php renderFooter(); ?>
