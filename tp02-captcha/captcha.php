<?php
require_once __DIR__ . '/functions.php';

function newCaptcha(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $_SESSION['captcha'] = $code;
    return $code;
}

if (!isset($_SESSION['captcha']) || isset($_GET['refresh'])) {
    newCaptcha();
}
$code = $_SESSION['captcha'];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $answer = strtoupper(trim($_POST['captcha'] ?? ''));
    if (!hash_equals($_SESSION['captcha'], $answer)) {
        flash('error', 'Code incorrect. Un nouveau challenge a été généré.');
        newCaptcha();
    } else {
        $success = true;
        flash('success', 'Captcha validé avec succès.');
        newCaptcha();
    }
    redirect(appUrl('captcha.php'));
}

renderHeader('TP 02 - Captcha');
?>
<h1>TP 02 - Vérification CAPTCHA</h1>
<section class="panel" style="max-width:600px">
    <p>Saisissez exactement le code affiché.</p>
    <div class="captcha-code" aria-label="Code captcha"><?= e($code) ?></div>
    <p><a class="btn secondary small" href="?refresh=1">Rafraîchir le code</a></p>
    <form method="post">
        <div class="field">
            <label for="captcha">Votre réponse</label>
            <input id="captcha" name="captcha" maxlength="6" required autocomplete="off">
        </div>
        <button class="btn" type="submit">Valider</button>
    </form>
</section>
<?php renderFooter(); ?>
