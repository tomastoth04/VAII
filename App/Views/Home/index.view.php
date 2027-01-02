<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
/** @var \App\Models\Game[] $recentGames */
/** @var array<int, array{average: float, count: int}> $ratings */
/** @var \App\Models\Game[] $topGames */
?>

<main id="main-content" class="page-shell">
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero-copy">
            <h1 id="hero-title">All your games<br><span class="text-gradient">in one place.</span></h1>
            <p class="hero-description">
                Discover new worlds, keep track of the games you love, and build your own gaming collection.
            </p>
            <div class="hero-actions">
                <a class="button button-primary" href="<?= $link->url('game.index') ?>">
                    Explore the catalog <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>
    </section>

    <section class="section-block" aria-labelledby="recent-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">RECENTLY ADDED GAMES</p>
                <h2 id="recent-title">Fresh into the Vault</h2>
            </div>
            <a class="text-link" href="<?= $link->url('game.index') ?>">
                Browse all games <span aria-hidden="true">→</span>
            </a>
        </div>
        <?php if (empty($recentGames)) : ?>
            <p class="empty-state">No recently added games available.</p>
        <?php else : ?>
            <div class="game-grid home-game-grid">
                <?php foreach ($recentGames as $game) : ?>
                    <?php require __DIR__ . '/../Game/_card.view.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="section-block" aria-labelledby="top-rated-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow">TOP RATED GAMES</p>
                <h2 id="top-rated-title">Best in the Vault</h2>
            </div>
            <a class="text-link" href="<?= $link->url('game.index') ?>">
                Browse all games <span aria-hidden="true">→</span>
            </a>
        </div>
        <?php if (empty($topGames)) : ?>
            <p class="empty-state">No top-rated games available.</p>
        <?php else : ?>
            <div class="game-grid home-game-grid">
                <?php foreach ($topGames as $game) : ?>
                    <?php require __DIR__ . '/../Game/_card.view.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="cta-panel" aria-labelledby="cta-title">
        <div>
            <p class="eyebrow">MAKE IT YOURS</p>
            <h2 id="cta-title">Your next favorite game is waiting.</h2>
            <p>Create your personal collection and keep your gaming plans organized.</p>
        </div>
        <?php if ($user->isLoggedIn()) : ?>
            <a class="button button-primary" href="<?= $link->url('library.index') ?>">
                Open My Library <span aria-hidden="true">→</span>
            </a>
        <?php else : ?>
            <a class="button button-primary" href="<?= $link->url('auth.register') ?>">
                Get started <span aria-hidden="true">→</span>
            </a>
        <?php endif; ?>
    </section>
</main>
