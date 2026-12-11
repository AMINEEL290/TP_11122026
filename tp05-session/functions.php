<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function appUrl(string $path): string
{
    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim($scriptDirectory, '/') . '/' . ltrim($path, '/');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}

function renderHeader(string $title, bool $withNav = true): void
{
    $name = $_SESSION['user_name'] ?? null;
    ?>
    <!doctype html>
    <html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> - TP PHP/MySQL</title>
        <link rel="stylesheet" href="<?= e(appUrl('style.css')) ?>">
    </head>
    <body>
    <?php if ($withNav): ?>
        <nav class="nav">
            <a class="brand" href="<?= e(appUrl('index.php')) ?>">TP 05 - Session</a>
            <div class="nav-links">
                <?php if ($name): ?>
                    <a href="<?= e(appUrl('profile.php')) ?>">Profil</a>
                    <a href="<?= e(appUrl('logout.php')) ?>">Déconnexion</a>
                <?php else: ?>
                    <a href="<?= e(appUrl('login.php')) ?>">Connexion</a>
                    <a href="<?= e(appUrl('register.php')) ?>">Inscription</a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
    <main class="container">
    <?php
    foreach (['success' => 'success', 'error' => 'error', 'info' => 'info'] as $key => $class) {
        $message = flash($key);
        if ($message !== null) {
            echo '<div class="alert ' . $class . '">' . e($message) . '</div>';
        }
    }
}

function renderFooter(): void
{
    ?>
    </main>
    <footer>Travaux pratiques - PHP &amp; MySQL</footer>
    </body>
    </html>
    <?php
}

