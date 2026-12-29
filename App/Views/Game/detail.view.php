<?php

use App\Helpers\ImageUpload;
use App\Models\GameImage;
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
/** @var string $tab Aktívna záložka pod detailom: "reviews" alebo "screenshots". */
/** @var \App\Models\GameImage[] $screenshots */
/** @var array<string, string> $screenshotErrors */
/** @var string $screenshotDescription */

$reviewCount = count($reviews);
$isScreenshotsTab = $tab === 'screenshots';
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
                        <a href="<?= $link->url('auth.login') ?>">Log in</a>
                        to add this game to your library or wishlist.
                    </p>
                <?php endif; ?>
            </section>
        </div>
    </article>

    <?php
    // Záložky sú odkazy (&tab=…) – každá má vlastnú adresu a funguje aj bez JavaScriptu.
    // id sekcie je názov aktívnej záložky, takže presmerovania s #reviews aj #screenshots skončia pri záložkách.
    ?>
    <section id="<?= $isScreenshotsTab ? 'screenshots' : 'reviews' ?>" class="section-block tabs-section">
        <nav class="tabs" aria-label="Reviews and screenshots">
            <a class="tab <?= $isScreenshotsTab ? '' : 'active' ?>"
               href="<?= $link->url('game.detail', ['id' => $game->getId()]) ?>#reviews"
                <?= $isScreenshotsTab ? '' : 'aria-current="page"' ?>>
                Reviews <span class="tab-count"><?= $reviewCount ?></span>
            </a>
            <a class="tab <?= $isScreenshotsTab ? 'active' : '' ?>"
               href="<?= $link->url('game.detail', ['id' => $game->getId(), 'tab' => 'screenshots']) ?>#screenshots"
                <?= $isScreenshotsTab ? 'aria-current="page"' : '' ?>>
                Screenshots <span class="tab-count"><?= count($screenshots) ?></span>
            </a>
        </nav>

        <?php if (!$isScreenshotsTab) : ?>
            <h2 class="visually-hidden">Reviews</h2>

            <?php if ($user->isLoggedIn()) : ?>
                <?php // Formulár neposiela ID recenzie – server si nájde recenziu prihláseného používateľa sám. ?>
                <form class="review-form form" method="post" action="<?= $link->url('game.saveReview') ?>">
                    <h3 class="review-form-title"><?= $myReview !== null ? 'Your review' : 'Write a review' ?></h3>
                    <input type="hidden" name="id" value="<?= $game->getId() ?>">

                    <div class="form-field review-rating-field">
                        <label for="review-rating">
                            Rating
                            <span class="rating-muted">(<?= Review::MIN_RATING ?>–<?= Review::MAX_RATING ?>)</span>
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
                        <textarea id="review-content" name="content" rows="4"
                                  maxlength="<?= Review::MAX_CONTENT_LENGTH ?>"
                                  placeholder="What did you like or dislike?"
                        ><?= e($reviewForm['content']) ?></textarea>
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
                        <?php require __DIR__ . '/_review.view.php'; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php else : ?>
            <h2 class="visually-hidden">Screenshots</h2>

            <?php if ($user->isLoggedIn()) : ?>
                <form class="review-form form" method="post" action="<?= $link->url('game.uploadScreenshot') ?>"
                      enctype="multipart/form-data">
                    <h3 class="review-form-title">Upload a screenshot</h3>
                    <input type="hidden" name="id" value="<?= $game->getId() ?>">

                    <div class="form-field">
                        <label for="screenshot-file">Image *</label>
                        <input type="file" id="screenshot-file" name="screenshot" required
                               accept="<?= e(implode(',', array_keys(ImageUpload::TYPES))) ?>">
                        <p>JPG, PNG or WebP, at most <?= ImageUpload::MAX_SIZE / 1024 / 1024 ?> MB.</p>
                        <?php if (isset($screenshotErrors['screenshot'])) : ?>
                            <p class="field-error"><?= e($screenshotErrors['screenshot']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="screenshot-description">
                            Description <span class="rating-muted">(optional)</span>
                        </label>
                        <input type="text" id="screenshot-description" name="description"
                               maxlength="<?= GameImage::MAX_DESCRIPTION_LENGTH ?>"
                               placeholder="What is in the screenshot?" value="<?= e($screenshotDescription) ?>">
                        <?php if (isset($screenshotErrors['description'])) : ?>
                            <p class="field-error"><?= e($screenshotErrors['description']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="button button-primary">Upload</button>
                    </div>
                </form>
            <?php else : ?>
                <p class="review-login">
                    <a href="<?= $link->url('auth.login') ?>">Log in</a> to upload screenshots of this game.
                </p>
            <?php endif; ?>

            <?php if (empty($screenshots)) : ?>
                <p class="empty-state">No screenshots yet.</p>
            <?php else : ?>
                <ul class="screenshot-grid">
                    <?php foreach ($screenshots as $screenshot) : ?>
                        <?php require __DIR__ . '/_screenshot.view.php'; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
