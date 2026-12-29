<?php

use App\Models\Review;
use App\Models\UserGame;

/** @var \App\Models\Game $game */
/** @var \App\Models\Genre[] $genres */
/** @var \App\Models\Platform[] $platforms */
/** @var \App\Models\Review[] $reviews */
/** @var float|null $averageRating */
/** @var \App\Models\Review|null $myReview */
/** @var array<string, string> $reviewErrors */
/** @var array{rating: int|string, content: string} $reviewForm */
/** @var \Framework\Auth\AppUser $user */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\UserGame|null $libraryEntry */

$reviewCount = count($reviews);
// Pri hre, ktorú používateľ ešte nemá, je vo výbere predvolený stav Backlog.
$selectedStatus = $libraryEntry?->getStatus() ?? 'backlog';
?>

<main id="main-content" class="page-shell">
    <a class="text-link" href="<?= $link->url('game.index') ?>">
        <span aria-hidden="true">←</span> Back to catalog
    </a>

    <article class="game-detail" aria-labelledby="game-title">
        <div class="game-detail-cover">
            <?php if ($game->getCoverImage()) : ?>
                <img src="<?= $link->asset(\App\Configuration::UPLOAD_URL . $game->getCoverImage()) ?>"
                     alt="<?= e($game->getTitle()) ?> cover art">
            <?php else : ?>
                <div class="game-detail-cover-empty" aria-hidden="true"></div>
            <?php endif; ?>
        </div>

        <div class="game-detail-info">
            <h1 id="game-title"><?= e($game->getTitle()) ?></h1>
            <?php if ($averageRating !== null) : ?>
                <p class="game-detail-rating">
                    <span class="rating-score">
                        <span aria-hidden="true">★</span> <?= number_format($averageRating, 1) ?>
                    </span>
                    <span class="rating-muted">/ 10</span>
                </p>
            <?php else : ?>
                <p class="game-detail-rating rating-muted">No ratings yet</p>
            <?php endif; ?>

            <?php if (!empty($genres)) : ?>
                <ul class="game-detail-genres" aria-label="Genres">
                    <?php foreach ($genres as $genre) : ?>
                        <li class="tag"><?= e($genre->getName()) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <dl class="game-detail-facts">
                <?php if ($game->getReleaseDate()) : ?>
                    <div>
                        <dt>Release date</dt>
                        <dd><?= e(date('M j, Y', strtotime($game->getReleaseDate()))) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if (!empty($platforms)) : ?>
                    <div>
                        <dt>Platforms</dt>
                        <dd><?= e(implode(', ', array_map(fn($platform) => $platform->getName(), $platforms))) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if ($game->getDeveloper()) : ?>
                    <div>
                        <dt>Developer</dt>
                        <dd><?= e($game->getDeveloper()) ?></dd>
                    </div>
                <?php endif; ?>
                <?php if ($game->getPublisher()) : ?>
                    <div>
                        <dt>Publisher</dt>
                        <dd><?= e($game->getPublisher()) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <?php if ($game->getDescription()) : ?>
                <?php // Najprv escapovať (e), až potom zalomenia riadkov na <br> – opačne by sa <br> zničili. ?>
                <p class="game-detail-description"><?= nl2br(e($game->getDescription())) ?></p>
            <?php endif; ?>

            <section id="my-library" class="library-box" aria-labelledby="my-library-title">
                <h2 id="my-library-title">My Library</h2>
                <?php if ($user->isLoggedIn()) : ?>
                    <?php if ($libraryEntry !== null) : ?>
                        <p class="library-box-note">
                            In your <?= $libraryEntry->getStatus() === UserGame::WISHLIST ? 'wishlist' : 'library' ?>
                            since <?= e(date('M j, Y', strtotime($libraryEntry->getAddedAt()))) ?>.
                        </p>
                    <?php endif; ?>

                    <?php
                    // Jeden formulár na pridanie aj zmenu – server podľa prihláseného používateľa a hry zistí,
                    // či záznam už existuje. Tlačidlo Remove ho cez formaction pošle na inú akciu.
                    ?>
                    <form class="form" method="post" action="<?= $link->url('library.save') ?>">
                        <input type="hidden" name="game_id" value="<?= $game->getId() ?>">
                        <input type="hidden" name="return" value="detail">

                        <div class="form-columns">
                            <div class="form-field">
                                <label for="library-status">Status</label>
                                <select id="library-status" name="status" required>
                                    <?php foreach (UserGame::STATUSES as $status => $label) : ?>
                                        <?php $selected = $status === $selectedStatus ? 'selected' : ''; ?>
                                        <option value="<?= e($status) ?>" <?= $selected ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="library-hours">
                                    Hours played <span class="rating-muted">(optional)</span>
                                </label>
                                <input type="number" id="library-hours" name="hours_played" min="0" step="1"
                                       max="<?= UserGame::MAX_HOURS_PLAYED ?>"
                                       value="<?= e($libraryEntry?->getHoursPlayed() ?? '') ?>">
                            </div>
                        </div>

                        <div class="form-actions">
                            <?php if ($libraryEntry !== null) : ?>
                                <?php // formnovalidate: pri odstránení nezáleží na tom, čo je v poli Hours played. ?>
                                <button type="submit" class="button button-quiet review-delete"
                                        formaction="<?= $link->url('library.remove') ?>" formnovalidate>
                                    Remove
                                </button>
                            <?php endif; ?>
                            <button type="submit" class="button button-primary">
                                <?= $libraryEntry !== null ? 'Save' : 'Add to My Library' ?>
                            </button>
                        </div>
                    </form>
                <?php else : ?>
                    <p class="review-login">
                        <a href="<?= $link->url('auth.login') ?>">Log in</a> to add this game to your library or wishlist.
                    </p>
                <?php endif; ?>
            </section>
        </div>
    </article>

    <section id="reviews" class="section-block" aria-labelledby="reviews-title">
        <h2 id="reviews-title" class="reviews-title">
            Reviews <span class="rating-muted">(<?= $reviewCount ?>)</span>
        </h2>

        <?php if ($user->isLoggedIn()) : ?>
            <?php // Formulár neposiela ID recenzie – server si nájde recenziu prihláseného používateľa sám. ?>
            <form class="review-form form" method="post" action="<?= $link->url('game.saveReview') ?>">
                <h3 class="review-form-title"><?= $myReview !== null ? 'Your review' : 'Write a review' ?></h3>
                <input type="hidden" name="id" value="<?= $game->getId() ?>">

                <div class="form-field review-rating-field">
                    <label for="review-rating">
                        Rating <span class="rating-muted">(<?= Review::MIN_RATING ?>–<?= Review::MAX_RATING ?>)</span>
                    </label>
                    <input type="number" id="review-rating" name="rating" step="1" required
                           min="<?= Review::MIN_RATING ?>" max="<?= Review::MAX_RATING ?>"
                           value="<?= e($reviewForm['rating']) ?>">
                    <?php if (isset($reviewErrors['rating'])) : ?>
                        <p class="field-error"><?= e($reviewErrors['rating']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-field">
                    <label for="review-content">Review <span class="rating-muted">(optional)</span></label>
                    <textarea id="review-content" name="content" rows="4" maxlength="<?= Review::MAX_CONTENT_LENGTH ?>"
                              placeholder="What did you like or dislike?"><?= e($reviewForm['content']) ?></textarea>
                    <?php if (isset($reviewErrors['content'])) : ?>
                        <p class="field-error"><?= e($reviewErrors['content']) ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="button button-primary">
                        <?= $myReview !== null ? 'Update review' : 'Publish review' ?>
                    </button>
                </div>
            </form>
        <?php else : ?>
            <p class="review-login">
                <a href="<?= $link->url('auth.login') ?>">Log in</a> to rate this game and write a review.
            </p>
        <?php endif; ?>

        <?php if (empty($reviews)) : ?>
            <p class="empty-state">No reviews yet.</p>
        <?php else : ?>
            <ul class="review-list">
                <?php foreach ($reviews as $review) : ?>
                    <?php $authorName = $review->getAuthor()?->getUsername() ?? 'Unknown user'; ?>
                    <li>
                        <article class="review">
                            <header class="review-header">
                                <?php // Kruh s prvým písmenom mena autora (namiesto profilovej fotky). ?>
                                <span class="review-avatar" aria-hidden="true">
                                    <?= e(mb_strtoupper(mb_substr($authorName, 0, 1))) ?>
                                </span>
                                <div class="review-meta">
                                    <span class="review-author"><?= e($authorName) ?></span>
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
                            <?php if ($user->isLoggedIn() && $review->canBeDeletedBy($user->getIdentity())) : ?>
                                <form class="review-actions" method="post"
                                      action="<?= $link->url('game.deleteReview') ?>">
                                    <input type="hidden" name="review_id" value="<?= $review->getId() ?>">
                                    <button type="submit" class="button button-quiet button-small review-delete">
                                        Delete review
                                    </button>
                                </form>
                            <?php endif; ?>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>
