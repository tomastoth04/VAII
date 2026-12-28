<?php

/**
 * Formulár žánru – spoločný pre pridanie (add.view.php) aj úpravu (edit.view.php).
 *
 * @var \App\Models\Genre $genre Nový (prázdny) alebo upravovaný žáner.
 * @var array<string, string> $errors Chyby z kontroly na serveri (kľúč = názov poľa).
 * @var \Framework\Support\LinkGenerator $link
 */

$isNew = $genre->getId() === null;
$maxName = \App\Models\Genre::MAX_NAME_LENGTH;
$maxDescription = \App\Models\Genre::MAX_DESCRIPTION_LENGTH;
?>

<form class="game-form" action="<?= $link->url('genre.save') ?>" method="post">
    <?php if (!$isNew) : ?>
        <input type="hidden" name="id" value="<?= $genre->getId() ?>">
    <?php endif; ?>

    <div class="game-form-field">
        <label for="name">Genre name *</label>
        <input type="text" id="name" name="name"
               value="<?= e($genre->getName()) ?>"
               placeholder="For example, Action" required maxlength="<?= $maxName ?>">
        <?php if (isset($errors['name'])) : ?>
            <p class="field-error"><?= e($errors['name']) ?></p>
        <?php endif; ?>
    </div>

    <div class="game-form-field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="5"
                  maxlength="<?= $maxDescription ?>"
                  placeholder="Write a short description..."><?= e($genre->getDescription() ?? '') ?></textarea>
        <?php if (isset($errors['description'])) : ?>
            <p class="field-error"><?= e($errors['description']) ?></p>
        <?php endif; ?>
    </div>

    <div class="game-form-actions">
        <a href="<?= $link->url('genre.index') ?>" class="button button-outline">Cancel</a>
        <button type="submit" class="button button-primary"><?= $isNew ? '+ Add Genre' : 'Save changes' ?></button>
    </div>
</form>
