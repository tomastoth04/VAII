<?php

/**
 * Profil používateľa (ProfileController::index) – verejný; formuláre na úpravu vidí len vlastník.
 *
 * @var \App\Models\User $profileUser Používateľ, ktorého profil sa zobrazuje.
 * @var bool $isOwnProfile True, ak je to profil prihláseného používateľa.
 * @var string $tab Aktívna záložka: "reviews" alebo "screenshots".
 * @var \App\Models\Review[] $reviews Recenzie používateľa.
 * @var \App\Models\GameImage[] $screenshots Screenshoty používateľa.
 * @var array{statusCounts: array<string, int>, hoursPlayed: int} $statistics Štatistiky knižnice.
 * @var array<string, string> $errors Chyby z formulárov profilu (kľúč = názov poľa).
 * @var \App\Models\Game[] $games Hry na výber obľúbenej (len vlastný profil).
 * @var \App\Models\Genre[] $genres Žánre na výber obľúbeného (len vlastný profil).
 * @var \App\Models\Platform[] $platforms Platformy na výber obľúbenej (len vlastný profil).
 * @var \Framework\Auth\AppUser $user
 * @var \Framework\Support\LinkGenerator $link
 */

use App\Helpers\ImageUpload;
use App\Models\Game;
use App\Models\UserGame;

$isScreenshotsTab = $tab === 'screenshots';
$profileUrl = $link->url('profile.index', ['id' => $profileUser->getId()]);
$screenshotsTabUrl = $link->url('profile.index', ['id' => $profileUser->getId(), 'tab' => 'screenshots']);
$favoriteGame = $profileUser->getFavoriteGame();
$favoriteGenre = $profileUser->getFavoriteGenre();
$favoritePlatform = $profileUser->getFavoritePlatform();
$noFavorite = '<span class="rating-muted">—</span>';
?>

<main id="main-content" class="page-shell">
    <section class="section-block" aria-labelledby="profile-title">
        <div class="profile-header">
            <?php
            $avatarUser = $profileUser;
            $avatarSize = 'large';
            require __DIR__ . '/_avatar.view.php';
            ?>
            <div class="profile-info">
                <h1 id="profile-title"><?= e($profileUser->getUsername()) ?></h1>
                <p class="profile-meta">
                    <span class="tag"><?= e(ucfirst($profileUser->getRole())) ?></span>
                    Member since <?= e(date('M j, Y', strtotime($profileUser->getCreatedAt()))) ?>
                </p>
                <?php if ($isOwnProfile) : ?>
                    <?php // Email vidí len vlastník – na cudzom profile sa nezobrazuje. ?>
                    <p class="profile-meta"><?= e($profileUser->getEmail()) ?></p>
                <?php endif; ?>

                <dl class="game-detail-facts profile-favorites">
                    <div>
                        <dt>Favorite game</dt>
                        <dd>
                            <?php if ($favoriteGame !== null) : ?>
                                <a href="<?= $link->url('game.detail', ['id' => $favoriteGame->getId()]) ?>">
                                    <?= e($favoriteGame->getTitle()) ?>
                                </a>
                            <?php else : ?>
                                <?= $noFavorite ?>
                            <?php endif; ?>
                        </dd>
                    </div>
                    <div>
                        <dt>Favorite genre</dt>
                        <dd><?= $favoriteGenre !== null ? e($favoriteGenre->getName()) : $noFavorite ?></dd>
                    </div>
                    <div>
                        <dt>Favorite platform</dt>
                        <dd><?= $favoritePlatform !== null ? e($favoritePlatform->getName()) : $noFavorite ?></dd>
                    </div>
                </dl>
            </div>
        </div>

        <ul class="profile-stats" aria-label="Library statistics">
            <?php foreach (UserGame::STATUSES as $status => $label) : ?>
                <li>
                    <span class="stat-number"><?= $statistics['statusCounts'][$status] ?></span>
                    <span class="stat-label"><?= e($label) ?></span>
                </li>
            <?php endforeach; ?>
            <li>
                <span class="stat-number"><?= $statistics['hoursPlayed'] ?></span>
                <span class="stat-label">Hours played</span>
            </li>
        </ul>

        <?php if ($isOwnProfile) : ?>
            <div id="profile-settings" class="profile-settings">
                <form class="form profile-panel" method="post" enctype="multipart/form-data"
                      action="<?= $link->url('profile.uploadAvatar') ?>">
                    <h2 class="review-form-title">Profile picture</h2>
                    <div class="form-field">
                        <label for="avatar-file">Image</label>
                        <input type="file" id="avatar-file" name="avatar" required
                               accept="<?= e(implode(',', array_keys(ImageUpload::TYPES))) ?>">
                        <p>
                            JPG, PNG or WebP, at most <?= ImageUpload::MAX_SIZE / 1024 / 1024 ?> MB.
                            It is shown cropped to a circle.
                        </p>
                        <?php if (isset($errors['avatar'])) : ?>
                            <p class="field-error"><?= e($errors['avatar']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="form-actions">
                        <?php if ($profileUser->getAvatar() !== null) : ?>
                            <?php // formaction: odošle formulár na inú akciu; formnovalidate: súbor netreba. ?>
                            <button type="submit" class="button button-quiet review-delete"
                                    formaction="<?= $link->url('profile.removeAvatar') ?>" formnovalidate>
                                Remove
                            </button>
                        <?php endif; ?>
                        <button type="submit" class="button button-primary">Upload</button>
                    </div>
                </form>

                <form class="form profile-panel" method="post" action="<?= $link->url('profile.saveFavorites') ?>">
                    <h2 class="review-form-title">Favorites</h2>
                    <?php
                    // [názov poľa, text, možnosti, aktuálne ID] – tri rovnaké selecty vypíše jeden cyklus.
                    $favoriteFields = [
                        ['favorite_game_id', 'Game', $games, $profileUser->getFavoriteGameId()],
                        ['favorite_genre_id', 'Genre', $genres, $profileUser->getFavoriteGenreId()],
                        ['favorite_platform_id', 'Platform', $platforms, $profileUser->getFavoritePlatformId()],
                    ];
                    ?>
                    <?php foreach ($favoriteFields as [$field, $label, $options, $currentId]) : ?>
                        <div class="form-field">
                            <label for="<?= $field ?>"><?= $label ?></label>
                            <select id="<?= $field ?>" name="<?= $field ?>">
                                <option value="">— none —</option>
                                <?php foreach ($options as $option) : ?>
                                    <?php
                                    $optionName = $option instanceof Game ? $option->getTitle() : $option->getName();
                                    $selected = $option->getId() === $currentId ? 'selected' : '';
                                    ?>
                                    <option value="<?= $option->getId() ?>" <?= $selected ?>>
                                        <?= e($optionName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                    <?php if (isset($errors['favorites'])) : ?>
                        <p class="field-error"><?= e($errors['favorites']) ?></p>
                    <?php endif; ?>
                    <div class="form-actions">
                        <button type="submit" class="button button-primary">Save favorites</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </section>

    <?php // id sekcie je názov aktívnej záložky – odkazy s #reviews aj #screenshots skončia pri záložkách. ?>
    <section id="<?= $isScreenshotsTab ? 'screenshots' : 'reviews' ?>" class="section-block tabs-section">
        <nav class="tabs" aria-label="Reviews and screenshots">
            <a class="tab <?= $isScreenshotsTab ? '' : 'active' ?>" href="<?= $profileUrl ?>#reviews"
                <?= $isScreenshotsTab ? '' : 'aria-current="page"' ?>>
                Reviews <span class="tab-count"><?= count($reviews) ?></span>
            </a>
            <a class="tab <?= $isScreenshotsTab ? 'active' : '' ?>"
               href="<?= $screenshotsTabUrl ?>#screenshots"
                <?= $isScreenshotsTab ? 'aria-current="page"' : '' ?>>
                Screenshots <span class="tab-count"><?= count($screenshots) ?></span>
            </a>
        </nav>

        <?php // Spoločné pohľady _review a _screenshot s $showGame = true ukážu namiesto autora hru. ?>
        <?php $showGame = true; ?>
        <?php if (!$isScreenshotsTab) : ?>
            <h2 class="visually-hidden">Reviews</h2>
            <?php if (empty($reviews)) : ?>
                <p class="empty-state">No reviews yet.</p>
            <?php else : ?>
                <ul class="review-list">
                    <?php foreach ($reviews as $review) : ?>
                        <?php require __DIR__ . '/../Game/_review.view.php'; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php else : ?>
            <h2 class="visually-hidden">Screenshots</h2>
            <?php if (empty($screenshots)) : ?>
                <p class="empty-state">No screenshots yet.</p>
            <?php else : ?>
                <ul class="screenshot-grid">
                    <?php foreach ($screenshots as $screenshot) : ?>
                        <?php require __DIR__ . '/../Game/_screenshot.view.php'; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
