<?php
/**
 * Formulár hry – spoločný pre pridanie (add.view.php) aj úpravu (edit.view.php).
 *
 * @var \App\Models\Game $game Nová (prázdna) alebo upravovaná hra.
 * @var \App\Models\Genre[] $genres Všetky žánre na výber.
 * @var int[] $selectedGenreIds ID žánrov, ktoré majú byť zaškrtnuté.
 * @var \App\Models\Platform[] $platforms Všetky platformy na výber.
 * @var int[] $selectedPlatformIds ID platforiem, ktoré majú byť zaškrtnuté.
 * @var array<string, string> $errors Chyby z kontroly na serveri (kľúč = názov poľa).
 * @var \Framework\Support\LinkGenerator $link
 */

$isNew = $game->getId() === null;
$maxText = \App\Models\Game::MAX_TEXT_LENGTH;
$maxDescription = \App\Models\Game::MAX_DESCRIPTION_LENGTH;
?>

<form class="form" action="<?= $link->url('game.save') ?>" method="post" enctype="multipart/form-data">
    <?php if (!$isNew) : ?>
        <input type="hidden" name="id" value="<?= $game->getId() ?>">
    <?php endif; ?>

    <div class="form-field">
        <label for="title">Game title *</label>
        <input type="text" id="title" name="title"
               value="<?= e($game->getTitle()) ?>"
               placeholder="For example, Cyberpunk 2077" required maxlength="<?= $maxText ?>">
        <?php if (isset($errors['title'])) : ?>
            <p class="field-error"><?= e($errors['title']) ?></p>
        <?php endif; ?>
    </div>

    <div class="form-field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="5"
                  maxlength="<?= $maxDescription ?>"
                  placeholder="Write a short description..."><?= e($game->getDescription()) ?></textarea>
        <?php if (isset($errors['description'])) : ?>
            <p class="field-error"><?= e($errors['description']) ?></p>
        <?php endif; ?>
    </div>

    <div class="form-field">
        <label for="release_date">Release date</label>
        <input type="date" id="release_date" name="release_date"
               value="<?= e($game->getReleaseDate()) ?>">
        <?php if (isset($errors['release_date'])) : ?>
            <p class="field-error"><?= e($errors['release_date']) ?></p>
        <?php endif; ?>
    </div>

    <div class="form-field">
        <label for="developer">Developer</label>
        <input type="text" id="developer" name="developer"
               value="<?= e($game->getDeveloper()) ?>"
               placeholder="For example, CD Projekt Red" maxlength="<?= $maxText ?>">
        <?php if (isset($errors['developer'])) : ?>
            <p class="field-error"><?= e($errors['developer']) ?></p>
        <?php endif; ?>
    </div>

    <div class="form-field">
        <label for="publisher">Publisher</label>
        <input type="text" id="publisher" name="publisher"
               value="<?= e($game->getPublisher()) ?>"
               placeholder="For example, CD Projekt" maxlength="<?= $maxText ?>">
        <?php if (isset($errors['publisher'])) : ?>
            <p class="field-error"><?= e($errors['publisher']) ?></p>
        <?php endif; ?>
    </div>

    <div class="form-field">
        <label for="cover">Cover image</label>
        <input type="file" id="cover" name="cover" accept="image/jpeg,image/png,image/webp">
        <?php if ($game->getCoverImage() !== null) : ?>
                <p>Current file: <?= e($game->getCoverImage()) ?>. Leave empty to keep it.</p>
        <?php endif; ?>
        <?php if (isset($errors['cover'])) : ?>
            <p class="field-error"><?= e($errors['cover']) ?></p>
        <?php endif; ?>
    </div>

    <?php // Žánre a platformy sú vedľa seba (na úzkej obrazovke pod sebou), pozri .form-columns v CSS. ?>
    <div class="form-columns">
        <div class="form-field">
            <label>Genres</label>
            <div class="checkbox-list">
                <?php foreach ($genres as $genre) : ?>
                    <label>
                        <?php // Ak hra žáner už má, checkbox sa zobrazí zaškrtnutý. ?>
                        <input type="checkbox" name="genres[]" value="<?= $genre->getId() ?>"
                            <?= in_array($genre->getId(), $selectedGenreIds, true) ? 'checked' : '' ?>>
                        <span><?= e($genre->getName()) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (isset($errors['genres'])) : ?>
                <p class="field-error"><?= e($errors['genres']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <label>Platforms</label>
            <div class="checkbox-list">
                <?php foreach ($platforms as $platform) : ?>
                    <label>
                        <?php // Ak hra platformu už má, checkbox sa zobrazí zaškrtnutý. ?>
                        <input type="checkbox" name="platforms[]" value="<?= $platform->getId() ?>"
                            <?= in_array($platform->getId(), $selectedPlatformIds, true) ? 'checked' : '' ?>>
                        <span><?= e($platform->getName()) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (isset($errors['platforms'])) : ?>
                <p class="field-error"><?= e($errors['platforms']) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="form-actions">
        <a href="<?= $link->url('game.manage') ?>" class="button button-outline">Cancel</a>
        <button type="submit" class="button button-primary"><?= $isNew ? '+ Add Game' : 'Save changes' ?></button>
    </div>
</form>
