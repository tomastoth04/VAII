<?php

/**
 * Jedna recenzia v zozname – spoločná pre detail hry a profil používateľa (vkladá sa cez require).
 *
 * V detaile hry ukazuje avatar a meno autora (odkaz na jeho profil) a tlačidlo Delete.
 * Na profile ($showGame = true) ukazuje namiesto autora hru – autor je stále ten istý – a bez tlačidla Delete.
 *
 * Očakáva premenné z pohľadu, ktorý ju vkladá:
 * @var \App\Models\Review $review
 * @var bool|null $showGame true = zobraziť hru namiesto autora (profil); predvolene false.
 * @var \Framework\Auth\AppUser $user
 * @var \Framework\Support\LinkGenerator $link
 */

$showGame ??= false;
$author = $review->getAuthor();
$authorUrl = $author !== null ? $link->url('profile.index', ['id' => $author->getId()]) : null;
$reviewGame = $showGame ? $review->getGame() : null;
?>
<li>
    <article class="review">
        <header class="review-header">
            <?php if (!$showGame) : ?>
                <?php
                $avatarUser = $author;
                $avatarSize = 'medium';
                ?>
                <?php if ($authorUrl !== null) : ?>
                    <?php // Avatar je odkaz len pre myš – klávesnica a čítačka obrazovky použijú odkaz na mene. ?>
                    <a class="avatar-link" href="<?= $authorUrl ?>" tabindex="-1" aria-hidden="true">
                        <?php require __DIR__ . '/../Profile/_avatar.view.php'; ?>
                    </a>
                <?php else : ?>
                    <?php require __DIR__ . '/../Profile/_avatar.view.php'; ?>
                <?php endif; ?>
            <?php endif; ?>
            <div class="review-meta">
                <?php if ($showGame && $reviewGame !== null) : ?>
                    <a class="review-author" href="<?= $link->url('game.detail', ['id' => $reviewGame->getId()]) ?>">
                        <?= e($reviewGame->getTitle()) ?>
                    </a>
                <?php elseif (!$showGame && $author !== null) : ?>
                    <a class="review-author" href="<?= $authorUrl ?>">
                        <?= e($author->getUsername()) ?>
                    </a>
                <?php else : ?>
                    <span class="review-author">Unknown</span>
                <?php endif; ?>
                <time class="review-date" datetime="<?= e($review->getCreatedAt()) ?>">
                    <?= e(date('M j, Y', strtotime($review->getCreatedAt()))) ?>
                </time>
            </div>
            <span class="review-score">
                <span aria-hidden="true">★</span> <?= $review->getRating() ?>
                <span class="rating-muted">/ 10</span>
            </span>
        </header>

        <?php if ($review->getContent()) : ?>
            <p class="review-content"><?= nl2br(e($review->getContent())) ?></p>
        <?php else : ?>
            <p class="review-content rating-muted">Rated without a written review.</p>
        <?php endif; ?>

        <?php // Tlačidlo je len pre pohodlie – skutočná kontrola je v deleteReview(). ?>
        <?php if (!$showGame && $user->isLoggedIn() && $review->canBeDeletedBy($user->getIdentity())) : ?>
            <form class="review-actions" method="post" action="<?= $link->url('game.deleteReview') ?>">
                <input type="hidden" name="review_id" value="<?= $review->getId() ?>">
                <button type="submit" class="button button-quiet button-small review-delete">Delete review</button>
            </form>
        <?php endif; ?>
    </article>
</li>
