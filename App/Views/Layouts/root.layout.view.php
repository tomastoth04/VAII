<?php

/** @var string $contentHTML */
/** @var \Framework\Auth\AppUser $user */
/** @var \Framework\Support\LinkGenerator $link */

/*
 * Router frameworku určuje aktuálny kontrolér a akciu pomocou GET parametrov
 * "c" a "a". Ak parameter "c" chýba, použije sa predvolený kontrolér "home".
 * Ak parameter "a" chýba, použije sa predvolená akcia "index".
 *
 * Hodnoty $currentController a $currentAction sa používajú na vizuálne
 * označenie aktuálnej stránky v navigácii triedou "active" a atribútom
 * aria-current="page".
 */
$currentController = strtolower($_GET['c'] ?? 'home');
$currentAction = $_GET['a'] ?? 'index';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="MyGameVault — keep your games, ratings and wishlist in one place.">
    <title><?= App\Configuration::APP_NAME ?></title>
    <!-- Favicons -->
<!--    <link rel="apple-touch-icon" sizes="180x180" href="--><?php //= $link->asset('favicons/apple-touch-icon.png') ?><!--">-->
<!--    <link rel="icon" type="image/png" sizes="32x32" href="--><?php //= $link->asset('favicons/favicon-32x32.png') ?><!--">-->
<!--    <link rel="icon" type="image/png" sizes="16x16" href="--><?php //= $link->asset('favicons/favicon-16x16.png') ?><!--">-->
<!--    <link rel="manifest" href="--><?php //= $link->asset('favicons/site.webmanifest') ?><!--">-->
<!--    <link rel="shortcut icon" href="--><?php //= $link->asset('favicons/favicon.ico') ?><!--">-->
    <link rel="icon" type="image/png" href="<?= $link->asset('images/logo.png') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL"
            crossorigin="anonymous"></script>
    <link rel="stylesheet" href="<?= $link->asset('css/style.css') ?>">
    <script src="<?= $link->asset('js/script.js') ?>"></script>
    <script src="<?= $link->asset('js/delete.js') ?>"></script>
    <script src="<?= $link->asset('js/username-check.js') ?>"></script>
    <script src="<?= $link->asset('js/password-match.js') ?>"></script>
    <script src="<?= $link->asset('js/role-form.js') ?>"></script>
    <script src="<?= $link->asset('js/dropdown.js') ?>"></script>
    <script src="<?= $link->asset('js/library.js') ?>"></script>
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= $link->url('home.index') ?>" aria-label="MyGameVault home">
            <img class="brand-logo" src="<?= $link->asset('images/logo.png') ?>" alt="MyGameVault logo">
            <span>MyGame<span class="brand-accent">Vault</span></span>
        </a>
        <nav class="primary-nav" aria-label="Main navigation">
<!--            <a class="nav-link active" href="--><?php //= $link->url('home.index') ?><!--" aria-current="page">Home</a>-->
<!--            <a class="nav-link" href="--><?php //= $link->url('game.index') ?><!--">Game Catalog</a>-->
<!--            <a class="nav-link" href="--><?php //= $link->url('game.manage') ?><!--">Manage Games</a>-->
            <a class="nav-link <?= $currentController === 'home' && $currentAction === 'index' ? 'active' : '' ?>"
               href="<?= $link->url('home.index') ?>"
                    <?= $currentController === 'home' && $currentAction === 'index' ? 'aria-current="page"' : '' ?>>
                Home
            </a>

            <a class="nav-link <?= $currentController === 'game' && $currentAction === 'index' ? 'active' : '' ?>"
               href="<?= $link->url('game.index') ?>"
                    <?= $currentController === 'game' && $currentAction === 'index' ? 'aria-current="page"' : '' ?>>
                Game Catalog
            </a>

            <?php if ($user->isLoggedIn()) : ?>
                <a class="nav-link <?= $currentController === 'library' ? 'active' : '' ?>"
                   href="<?= $link->url('library.index') ?>"
                    <?= $currentController === 'library' ? 'aria-current="page"' : '' ?>>
                    My Library
                </a>
            <?php endif; ?>

            <?php if ($user->isLoggedIn() && $user->canManageCatalog()) : ?>
                <?php
                // Položky menu Management: [kontrolér, akcia, route, text]. Manage Users vidí len admin.
                $manageLinks = [
                    ['game', 'manage', 'game.manage', 'Manage Games'],
                    ['genre', 'index', 'genre.index', 'Manage Genres'],
                    ['platform', 'index', 'platform.index', 'Manage Platforms'],
                ];
                if ($user->isAdmin()) {
                    $manageLinks[] = ['admin', 'index', 'admin.index', 'Manage Users'];
                }
                // Management je zvýraznené na všetkých stránkach správy (aj pri pridávaní a úprave).
                $gameManageActions = ['manage', 'add', 'edit', 'save'];
                $inManagement = in_array($currentController, ['genre', 'platform', 'admin'], true)
                    || ($currentController === 'game' && in_array($currentAction, $gameManageActions, true));
                ?>
                <?php // <details> funguje aj bez JS; dropdown.js pridá zatváranie klikom mimo menu a klávesom Esc. ?>
                <details class="nav-dropdown">
                    <summary class="nav-link <?= $inManagement ? 'active' : '' ?>">Management</summary>
                    <ul class="nav-dropdown-menu">
                        <?php foreach ($manageLinks as [$controller, $action, $route, $label]) : ?>
                            <?php $isCurrent = $currentController === $controller && $currentAction === $action; ?>
                            <li>
                                <a class="nav-dropdown-link <?= $isCurrent ? 'active' : '' ?>"
                                   href="<?= $link->url($route) ?>" <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                                    <?= e($label) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
            <?php endif; ?>

        </nav>
        <div class="header-actions">
            <?php if ($user->isLoggedIn()) : ?>
                <?php
                // Meno zadal používateľ pri registrácii, preto ho vypisujeme cez e() (ochrana pred XSS).
                $avatarUser = $user->getIdentity();
                $avatarSize = 'small';
                ?>
                <a class="header-user" href="<?= $link->url('profile.index') ?>" title="My profile">
                    <?php require __DIR__ . '/../Profile/_avatar.view.php'; ?>
                    <span class="header-user-name">
                        <span class="visually-hidden">Logged in as </span><?= e($user->getName()) ?>
                    </span>
                </a>
                <a class="button button-quiet button-small" href="<?= $link->url('auth.logout') ?>">Log out</a>
            <?php else : ?>
                <a class="button button-quiet button-small" href="<?= $link->url('auth.login') ?>">Log in</a>
                <a class="button button-primary button-small" href="<?= $link->url('auth.register') ?>">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php // site-content zaberie voľné miesto, aby pätička bola pri krátkej stránke dole (pozri style.css). ?>
<div class="site-content container-fluid mt-3">
    <div class="web-content">
        <?= $contentHTML ?>
    </div>
</div>

<footer class="site-footer">
    <div class="footer-inner">
        <a class="brand footer-brand" href="<?= $link->url('home.index') ?>">
            <img class="brand-logo" src="<?= $link->asset('images/logo.png') ?>" alt="MyGameVault logo">
            <span>MyGame<span class="brand-accent">Vault</span></span>
        </a>
        <p>Keep your gaming world together.</p>
        <span class="footer-copy">© 2026 MyGameVault</span>
    </div>
</footer>
</body>
</html>
