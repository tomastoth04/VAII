<?php

/**
 * Jeden screenshot v galérii – spoločný pre detail hry a profil používateľa (vkladá sa cez require).
 *
 * V detaile hry ukazuje autora (odkaz na jeho profil) a tlačidlo Delete, na profile ($showGame = true)
 * namiesto autora hru a bez tlačidla Delete. Klik na obrázok ho otvorí v plnej veľkosti v novej karte.
 *
 * Očakáva premenné z pohľadu, ktorý ho vkladá:
 * @var \App\Models\GameImage $screenshot
 * @var bool|null $showGame true = zobraziť hru namiesto autora (profil); predvolene false.
 * @var \Framework\Auth\AppUser $user
 * @var \Framework\Support\LinkGenerator $link
 */

$showGame ??= false;
$author = $screenshot->getAuthor();
$authorUrl = $author !== null ? $link->url('profile.index', ['id' => $author->getId()]) : null;
$screenshotGame = $screenshot->getGame();
$imageUrl = $link->asset(\App\Configuration::UPLOAD_URL . $screenshot->getFileName());
$imageAlt = $screenshot->getDescription() ?? 'Screenshot of ' . ($screenshotGame?->getTitle() ?? 'a game');
?>
<li class="screenshot">
    <?php // Nová karta; noopener jej zakáže prístup k tejto stránke cez window.opener. ?>
    <a class="screenshot-link" href="<?= $imageUrl ?>" target="_blank" rel="noopener">
        <img class="screenshot-image" src="<?= $imageUrl ?>" loading="lazy" alt="<?= e($imageAlt) ?>">
    </a>
    <div class="screenshot-info">
        <?php if ($screenshot->getDescription()) : ?>
            <p class="screenshot-description"><?= e($screenshot->getDescription()) ?></p>
        <?php endif; ?>
        <p class="screenshot-meta">
            <?php if ($showGame && $screenshotGame !== null) : ?>
                <a href="<?= $link->url('game.detail', ['id' => $screenshotGame->getId()]) ?>">
                    <?= e($screenshotGame->getTitle()) ?>
                </a>
            <?php elseif (!$showGame && $author !== null) : ?>
                <?php
                $avatarUser = $author;
                $avatarSize = 'small';
                ?>
                <?php // Avatar je odkaz len pre myš – klávesnica a čítačka obrazovky použijú odkaz na mene. ?>
                <a class="avatar-link" href="<?= $authorUrl ?>" tabindex="-1" aria-hidden="true">
                    <?php require __DIR__ . '/../Profile/_avatar.view.php'; ?>
                </a>
                <a href="<?= $authorUrl ?>"><?= e($author->getUsername()) ?></a>
            <?php endif; ?>
            <span aria-hidden="true">·</span>
            <time datetime="<?= e($screenshot->getUploadedAt()) ?>">
                <?= e(date('M j, Y', strtotime($screenshot->getUploadedAt()))) ?>
            </time>
        </p>

        <?php // Tlačidlo je len pre pohodlie – skutočná kontrola je v deleteScreenshot(). ?>
        <?php if (!$showGame && $user->isLoggedIn() && $screenshot->canBeDeletedBy($user->getIdentity())) : ?>
            <form class="review-actions" method="post" action="<?= $link->url('game.deleteScreenshot') ?>">
                <input type="hidden" name="screenshot_id" value="<?= $screenshot->getId() ?>">
                <button type="submit" class="button button-quiet button-small review-delete">Delete</button>
            </form>
        <?php endif; ?>
    </div>
</li>
