<?php

use App\Models\User;

/** @var array<string, string> $errors */
/** @var string $username */
/** @var string $email */
/** @var \Framework\Support\LinkGenerator $link */


?>

<main id="main-content" class="page-shell">
    <section class="game-form-panel auth-panel" aria-labelledby="register-title">
        <h1 id="register-title">Create Account</h1>

        <form class="game-form" method="post" action="<?= $link->url('auth.register') ?>">
            <div class="game-form-field">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>"
                       autocomplete="username" required autofocus
                       pattern="<?= e(User::USERNAME_PATTERN) ?>"
                       maxlength="<?= User::USERNAME_MAX_LENGTH ?>"
                       title="3–50 characters: letters, digits, dot, underscore or hyphen."
                       data-check-url="<?= $link->url('auth.checkUsername') ?>">
                <p class="field-error username-taken" hidden></p>
                <?php
                if (isset($errors['username'])) : ?>
                    <p class="field-error"><?= e($errors['username']) ?></p>
                <?php
                endif; ?>
            </div>

            <div class="game-form-field">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>"
                       autocomplete="email" required maxlength="<?= User::EMAIL_MAX_LENGTH ?>">
                <?php
                if (isset($errors['email'])) : ?>
                    <p class="field-error"><?= e($errors['email']) ?></p>
                <?php
                endif; ?>
            </div>

            <?php
            // Heslá do formulára nikdy nevraciame (žiadny value). ?>
            <div class="game-form-field">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" autocomplete="new-password" required
                       minlength="<?= User::MIN_PASSWORD_LENGTH ?>">
                <?php
                if (isset($errors['password'])) : ?>
                    <p class="field-error"><?= e($errors['password']) ?></p>
                <?php
                endif; ?>
            </div>

            <div class="game-form-field">
                <label for="password_confirm">Confirm Password *</label>
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required
                       minlength="<?= User::MIN_PASSWORD_LENGTH ?>">
                <?php
                if (isset($errors['password_confirm'])) : ?>
                    <p class="field-error"><?= e($errors['password_confirm']) ?></p>
                <?php
                endif; ?>
            </div>

            <div class="game-form-actions">
                <button type="submit" name="submit" class="button button-primary">Register</button>
            </div>
        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="<?= $link->url('auth.login') ?>">Log in</a>
        </p>
    </section>
</main>
