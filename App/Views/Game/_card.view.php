<?php
/**
 * Karta hry – spoločná pre katalóg, obe sekcie na Home a náhľad pri úprave hry (vkladá sa cez require).
 *
 * Očakáva premenné z pohľadu, ktorý ju vkladá:
 * @var \App\Models\Game $game
 * @var array<int, array{average: float, count: int}> $ratings Hodnotenia podľa ID hry (Review::getRatingSummaries).
 * @var \Framework\Support\LinkGenerator $link
 * @var \App\Models\UserGame|null $libraryEntry (nepovinné) Záznam z My Library – karta ukáže stav a čas hrania.
 *
 * Atribúty data-* používa JavaScript katalógu (public/js/script.js) na filtrovanie a triedenie.
 */

// Mimo My Library premenná neexistuje – bez ?? null by PHP hlásilo nedefinovanú premennú.
$libraryEntry ??= null;
$detailUrl = $link->url('game.detail', ['id' => $game->getId()]);
$rating = $ratings[$game->getId()] ?? null;
// Žánre jedným SQL dotazom na hru (namiesto Genre::getOne() pre každý žáner).
$genreNames = array_map(fn($genre) => $genre->getName(), $game->getGenres());
$platformNames = array_map(fn($platform) => $platform->getName(), $game->getPlatforms());
?>
<article class="game-card"
         data-title="<?= e($game->getTitle()) ?>"
         data-genres="<?= e(implode(',', $game->getGenreIds())) ?>"
         data-platforms="<?= e(implode(',', $game->getPlatformIds())) ?>"
         data-release-date="<?= e($game->getReleaseDate()) ?>"
         data-added-at="<?= e($game->getAddedAt()) ?>"
         data-rating="<?= $rating !== null ? $rating['average'] : '' ?>"
>
    <div class="cover-wrap">
        <?php if ($libraryEntry !== null) : ?>
            <span class="status-badge status-<?= e($libraryEntry->getStatus()) ?>">
                <?= e($libraryEntry->getStatusLabel()) ?>
                <?php if ($libraryEntry->getHoursPlayed() !== null) : ?>
                    · <span class="status-badge-hours"><?= $libraryEntry->getHoursPlayed() ?> h</span>
                <?php endif; ?>
            </span>
        <?php endif; ?>
        <a href="<?= $detailUrl ?>" tabindex="-1" aria-hidden="true">
            <?php if ($game->getCoverImage()) : ?>
                <img class="game-cover-image"
                     src="<?= $link->asset(\App\Configuration::UPLOAD_URL . $game->getCoverImage()) ?>"
                     alt="<?= e($game->getTitle()) ?> cover art">
            <?php else : ?>
                <span class="game-cover-image game-cover-placeholder"></span>
            <?php endif; ?>
        </a>
    </div>
    <div class="game-card-info">
        <div>
            <h3><a href="<?= $detailUrl ?>"><?= e($game->getTitle()) ?></a></h3>
            <?php if (!empty($genreNames)) : ?>
                <p class="game-meta"><?= e(implode(' · ', $genreNames)) ?></p>
            <?php endif; ?>
            <?php if ($game->getReleaseDate()) : ?>
                <p class="game-year"><?= e($game->getReleaseDate()) ?></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="game-card-footer">
        <?php // Platformy v pätičke ako v statickej verzii (vývojár je v detaile hry). ?>
        <span><?= e(implode(' · ', $platformNames)) ?></span>
        <?php if ($rating !== null) : ?>
            <span class="rating" title="<?= $rating['count'] ?> review(s)">
                <span aria-hidden="true">★</span> <?= number_format($rating['average'], 1) ?>
            </span>
        <?php else : ?>
            <span class="rating-muted">No ratings yet</span>
        <?php endif; ?>
    </div>
</article>
