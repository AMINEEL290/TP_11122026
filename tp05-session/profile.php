<?php
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['user_id'])) {
    redirect(appUrl('login.php'));
}

renderHeader('TP 05 - Profil');
?>
<h1>Espace membre</h1>
<section class="panel" style="max-width:600px">
    <h2>Bienvenue, <?= e($_SESSION['user_name']) ?></h2>
    <p><strong>E-mail :</strong> <?= e($_SESSION['user_email']) ?></p>
    <p>Cette page n'est accessible qu'à un utilisateur connecté.</p>
    <a class="btn danger" href="<?= e(appUrl('logout.php')) ?>">Se déconnecter</a>
</section>
<?php renderFooter(); ?>
