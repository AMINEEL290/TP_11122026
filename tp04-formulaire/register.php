<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

$errors = [];
$values = ['name' => '', 'email' => '', 'password' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['name'] = trim($_POST['name'] ?? '');
    $values['email'] = trim($_POST['email'] ?? '');
    $values['password'] = (string) ($_POST['password'] ?? '');

    if ($values['name'] === '' || mb_strlen($values['name']) < 2) {
        $errors['name'] = 'Le nom doit contenir au moins 2 caractères.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Adresse e-mail invalide.';
    }
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $values['password'])) {
        $errors['password'] = '8 caractères avec majuscule, minuscule et chiffre.';
    }

    if (!$errors) {
        try {
            $pdo = getDb();
            $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
            $check->execute(['email' => $values['email']]);
            if ($check->fetch()) {
                $errors['email'] = 'Cette adresse est déjà enregistrée.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (:name, :email, :password)');
                $stmt->execute([
                    'name' => $values['name'],
                    'email' => $values['email'],
                    'password' => password_hash($values['password'], PASSWORD_DEFAULT),
                ]);
                flash('success', 'Inscription réussie. Vous pouvez maintenant vous connecter.');
                redirect(appUrl('register.php'));
            }
        } catch (Throwable $exception) {
            $errors['database'] = 'Base de données indisponible. Importez schema.sql.';
        }
    }
}

renderHeader('TP 04 - Inscription');
?>
<h1>TP 04 - Formulaire d'inscription</h1>
<section class="panel" style="max-width:650px">
    <?php if (isset($errors['database'])): ?><div class="alert error"><?= e($errors['database']) ?></div><?php endif ?>
    <form method="post" novalidate>
        <div class="field">
            <label for="name">Nom complet</label>
            <input id="name" name="name" maxlength="100" value="<?= e($values['name']) ?>" required>
            <?php if (isset($errors['name'])): ?><span class="error-text"><?= e($errors['name']) ?></span><?php endif ?>
        </div>
        <div class="field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" maxlength="255" value="<?= e($values['email']) ?>" required>
            <?php if (isset($errors['email'])): ?><span class="error-text"><?= e($errors['email']) ?></span><?php endif ?>
        </div>
        <div class="field">
            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" minlength="8" required>
            <?php if (isset($errors['password'])): ?><span class="error-text"><?= e($errors['password']) ?></span><?php endif ?>
        </div>
        <button class="btn" type="submit">S'inscrire</button>
    </form>
</section>
<?php renderFooter(); ?>

