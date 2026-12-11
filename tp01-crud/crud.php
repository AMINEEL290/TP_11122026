<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

$errors = [];
$form = ['name' => '', 'category' => '', 'description' => ''];
$edit = null;

try {
    $pdo = getDb();

    if (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT * FROM items WHERE id = :id');
        $stmt->execute(['id' => (int) $_GET['edit']]);
        $edit = $stmt->fetch();
        if ($edit) {
            $form = $edit;
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $form['name'] = trim($_POST['name'] ?? '');
        $form['category'] = trim($_POST['category'] ?? '');
        $form['description'] = trim($_POST['description'] ?? '');

        if ($form['name'] === '') $errors['name'] = 'Le nom est obligatoire.';
        if ($form['category'] === '') $errors['category'] = 'La catégorie est obligatoire.';

        if (!$errors) {
            if (!empty($_POST['id'])) {
                $stmt = $pdo->prepare('UPDATE items SET name = :name, category = :category, description = :description WHERE id = :id');
                $stmt->execute([
                    'name' => $form['name'],
                    'category' => $form['category'],
                    'description' => $form['description'],
                    'id' => (int) $_POST['id'],
                ]);
                flash('success', 'Enregistrement modifié.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO items (name, category, description) VALUES (:name, :category, :description)');
                $stmt->execute([
                    'name' => $form['name'],
                    'category' => $form['category'],
                    'description' => $form['description'],
                ]);
                flash('success', 'Enregistrement ajouté.');
            }
            redirect(appUrl('crud.php'));
        }
    }

    if (isset($_GET['delete'])) {
        $stmt = $pdo->prepare('DELETE FROM items WHERE id = :id');
        $stmt->execute(['id' => (int) $_GET['delete']]);
        flash('success', 'Enregistrement supprimé.');
        redirect(appUrl('crud.php'));
    }

    $search = trim($_GET['q'] ?? '');
    if ($search !== '') {
        $stmt = $pdo->prepare('SELECT * FROM items WHERE name LIKE :q OR category LIKE :q OR description LIKE :q ORDER BY id DESC');
        $stmt->execute(['q' => '%' . $search . '%']);
    } else {
        $stmt = $pdo->query('SELECT * FROM items ORDER BY id DESC');
    }
    $items = $stmt->fetchAll();
} catch (Throwable $exception) {
    $dbError = $exception->getMessage();
    $items = [];
}

renderHeader('TP 01 - CRUD');
?>
<h1>TP 01 - CRUD</h1>
<div class="grid">
    <section class="panel">
        <h2><?= $edit ? 'Modifier un élément' : 'Ajouter un élément' ?></h2>
        <form method="post">
            <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
            <div class="field">
                <label for="name">Nom *</label>
                <input id="name" name="name" maxlength="100" required value="<?= e($form['name']) ?>">
                <?php if (isset($errors['name'])): ?><span class="error-text"><?= e($errors['name']) ?></span><?php endif; ?>
            </div>
            <div class="field">
                <label for="category">Catégorie *</label>
                <input id="category" name="category" maxlength="60" required value="<?= e($form['category']) ?>">
                <?php if (isset($errors['category'])): ?><span class="error-text"><?= e($errors['category']) ?></span><?php endif; ?>
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description"><?= e($form['description']) ?></textarea>
            </div>
            <button class="btn" type="submit"><?= $edit ? 'Mettre à jour' : 'Ajouter' ?></button>
            <?php if ($edit): ?><a class="btn secondary" href="<?= e(appUrl('crud.php')) ?>">Annuler</a><?php endif; ?>
        </form>
    </section>

    <section class="panel">
        <h2>Recherche</h2>
        <form method="get" class="actions">
            <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Nom, catégorie, description">
            <button class="btn" type="submit">Rechercher</button>
        </form>
    </section>
</div>

<?php if (isset($dbError)): ?>
    <div class="alert error">Base de données indisponible. Importez <code>schema.sql</code> puis vérifiez <code>config.php</code>.</div>
<?php elseif (!$items): ?>
    <div class="panel">Aucun enregistrement.</div>
<?php else: ?>
    <div class="panel" style="overflow-x:auto">
        <table>
            <thead><tr><th>Nom</th><th>Catégorie</th><th>Description</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['name']) ?></td>
                    <td><?= e($item['category']) ?></td>
                    <td><?= e($item['description']) ?></td>
                    <td class="actions">
                        <a class="btn small" href="?edit=<?= (int) $item['id'] ?>">Modifier</a>
                        <a class="btn small danger" href="?delete=<?= (int) $item['id'] ?>" onclick="return confirm('Supprimer cet élément ?')">Supprimer</a>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php endif ?>
<?php renderFooter(); ?>

