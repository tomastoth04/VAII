<?php

/**
 * Katalóg hier. Vyhľadávanie, filtre a triedenie spracúva JavaScript priamo v prehliadači (public/js/script.js)
 * nad atribútmi data-* kariet – formuláre sa na server neodosielajú.
 *
 * @var \App\Models\Game[] $games
 * @var \App\Models\Genre[] $genres
 * @var \App\Models\Platform[] $platforms
 * @var array<int, array{average: float, count: int}> $ratings Hodnotenia podľa ID hry (Review::getRatingSummaries).
 * @var \Framework\Support\LinkGenerator $link
 */
?>

<main id="main-content" class="page-shell catalog-page">
    <section class="catalog-intro" aria-labelledby="catalog-title">
        <div>
            <p class="eyebrow">FIND YOUR NEXT ADVENTURE</p>
            <h1 id="catalog-title">Game Catalog</h1>
            <p class="hero-description">Discover your next favorite game.</p>
        </div>
        <div class="catalog-stat">
            <span class="stat-number"><?= count($games) ?></span>
            <span class="stat-label">games to explore</span>
        </div>
    </section>

    <?php
    // Formuláre majú metódu GET. Framework určuje controller a akciu podľa parametrov c a a – keby chýbali
    // v skrytom poli, prehliadač by ich pri odoslaní z adresy vynechal a router by zobrazil Home.
    ?>
    <form class="catalog-toolbar" action="<?= $link->url('game.index') ?>" method="get" role="search">
        <input type="hidden" name="c" value="game">
        <label class="search-field">
            <span class="search-icon" aria-hidden="true">🔍︎</span>
            <span class="visually-hidden">Search games</span>
            <input type="search" name="q" placeholder="Search by game title..." autocomplete="off">
        </label>
        <label class="sort-field">
            <span>Sort by</span>
            <select name="sort">
                <option value="release-desc">Newest releases</option>
                <option value="added-desc">Recently added</option>
                <option value="title-asc">Title A–Z</option>
                <option value="rating-desc">Top rated</option>
            </select>
        </label>
    </form>

    <div class="catalog-layout">
        <aside class="filter-panel" aria-labelledby="filters-title">
            <form id="catalog-filter-form" action="<?= $link->url('game.index') ?>" method="get"
                  aria-label="Apply catalog filters">
                <input type="hidden" name="c" value="game">
                <div class="filter-header">
                    <h2 id="filters-title">Filters</h2>
                    <a class="reset-link" href="<?= $link->url('game.index') ?>">Reset</a>
                </div>

                <fieldset class="filter-group"><legend>Genre</legend>
                    <?php foreach ($genres as $genre) : ?>
                        <label class="check-row">
                            <input type="checkbox" name="genre[]" value="<?= e($genre->getId()) ?>">
                            <span><?= e($genre->getName()) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset class="filter-group"><legend>Platform</legend>
                    <?php foreach ($platforms as $platform) : ?>
                        <label class="check-row">
                            <input type="checkbox" name="platform[]" value="<?= e($platform->getId()) ?>">
                            <span><?= e($platform->getName()) ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset class="filter-group rating-filter"><legend>Minimum rating</legend>
                    <label class="check-row">
                        <input type="radio" name="rating" value="" checked><span>Any rating</span>
                    </label>
                    <label class="check-row">
                        <input type="radio" name="rating" value="9"><span>★★★★★ 9.0+</span>
                    </label>
                    <label class="check-row">
                        <input type="radio" name="rating" value="8"><span>★★★★☆ 8.0+</span>
                    </label>
                    <label class="check-row">
                        <input type="radio" name="rating" value="7"><span>★★★☆☆ 7.0+</span>
                    </label>
                </fieldset>
            </form>
        </aside>

        <section class="results-section" aria-labelledby="results-title">
            <div class="results-heading">
                <div>
                    <h2 id="results-title">Explore games</h2>
                    <p>Showing <strong><?= count($games) ?></strong> games</p>
                </div>
            </div>
            <div class="game-grid catalog-game-grid">
                <?php foreach ($games as $game) : ?>
                    <?php require __DIR__ . '/_card.view.php'; ?>
                <?php endforeach; ?>
            </div>
            <p class="empty-state" hidden>No games match your search or filters.</p>
        </section>
    </div>
</main>
