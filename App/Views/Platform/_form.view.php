<?php

/**
 * Formulár platformy – spoločný pre pridanie (add.view.php) aj úpravu (edit.view.php).
 *
 * @var \App\Models\Platform $platform Nová (prázdna) alebo upravovaná platforma.
 * @var array<string, string> $errors Chyby z kontroly na serveri (kľúč = názov poľa).
 * @var \Framework\Support\LinkGenerator $link
 */

$isNew = $platform->getId() === null;
?>

<form class="form" action="<?= $link->url('platform.save') ?>" method="post">
    <?php if (!$isNew) : ?>
        <input type="hidden" name="id" value="<?= $platform->getId() ?>">
    <?php endif; ?>

    <div class="form-field">
        <label for="name">Platform name *</label>
        <input type="text" id="name" name="name"
               value="<?= e($platform->getName()) ?>"
               placeholder="For example, PC" required maxlength="<?= \App\Models\Platform::MAX_NAME_LENGTH ?>">
        <?php if (isset($errors['name'])) : ?>
            <p class="field-error"><?= e($errors['name']) ?></p>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <a href="<?= $link->url('platform.index') ?>" class="button button-outline">Cancel</a>
        <button type="submit" class="button button-primary"><?= $isNew ? '+ Add Platform' : 'Save changes' ?></button>
    </div>
</form>
