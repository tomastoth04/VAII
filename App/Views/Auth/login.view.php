<?php

/** @var string|null $message */
/** @var string $username */
/** @var \Framework\Support\LinkGenerator $link */
?>

<main id="main-content" class="page-shell">
    <section class="form-panel auth-panel" aria-labelledby="login-title">
        <h1 id="login-title">Log in</h1>

        <?php if (!empty($message)) : ?>
            <p class="form-error" role="alert"><?= e($message) ?></p>
        <?php endif; ?>

        <form class="form" method="post" action="<?= $link->url('auth.login') ?>">
            <div class="form-field">
                <label for="username">Username</label>
                <?php // Po neúspešnom prihlásení je meno vyplnené – kurzor ide rovno do poľa hesla. ?>
                <input type="text" id="username" name="username" value="<?= e($username) ?>"
                       autocomplete="username" required <?= empty($username) ? 'autofocus' : '' ?>>
            </div>

            <div class="form-field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password"
                       required <?= !empty($username) ? 'autofocus' : '' ?>>
            </div>

            <div class="form-actions">
                <button type="submit" name="submit" class="button button-primary">Log in</button>
            </div>
        </form>
        <p class="auth-switch">
            Don't have an account?
            <a href="<?= $link->url('auth.register') ?>">Create One</a>
        </p>
    </section>
</main>
