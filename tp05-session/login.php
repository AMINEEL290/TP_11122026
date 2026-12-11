<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/db.php';

if (isset($_SESSION['user_id'])) {
    redirect(appUrl('profile.php'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    try {
        $pdo = getDb();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            redirect(appUrl('profile.php'));
        }
        $error = 'Identifiants incorrects.';
    } catch (Throwable $exception) {
        $error = 'Base de données indisponible. Importez schema.sql.';
    }
}

renderHeader('TP 05 - Connexion');
?>
<h1>TP 05 - Connexion</h1>
<section class="panel" style="max-width:500px">
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif ?>
    <form method="post">
        <div class="field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="field">
            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" required>
        </div>
        <button class="btn" type="submit">Se connecter</button>
        <a class="btn secondary" href="<?= e(appUrl('register.php')) ?>">Créer un compte</a>
    </form>
</section>
<?php renderFooter(); ?>
