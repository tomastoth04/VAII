<?php

/**
 * My Library – spoločný pohľad pre záložky Library (LibraryController::index) a Wishlist (::wishlist).
 *
 * @var string $tab Aktívna záložka: "library" alebo "wishlist".
 * @var \App\Models\UserGame[] $entries Záznamy na zobrazenie.
 * @var int $libraryCount Počet hier v knižnici (na záložku).
 * @var int $wishlistCount Počet hier vo wishliste (na záložku).
 * @var array<int, array{average: float, count: int}> $ratings Hodnotenia pre karty hier.
 * @var \Framework\Support\LinkGenerator $link
 */

use App\Models\UserGame;

$isWishlist = $tab === 'wishlist';
// Počet hier v každom stave – pre tlačidlá filtra v záložke Library.
$statusCounts = array_count_values(array_map(fn(UserGame $entry) => $entry->getStatus(), $entries));
?>

<main id="main-content" class="page-shell">
    <section class="section-block" aria-labelledby="library-title">
        <div class="section-heading">
            <div>
                <h1 id="library-title">My Library</h1>
            </div>
        </div>

        <nav class="library-tabs" aria-label="My Library sections">
            <a class="library-tab <?= $isWishlist ? '' : 'active' ?>" href="<?= $link->url('library.index') ?>"
                <?= $isWishlist ? '' : 'aria-current="page"' ?>>
                Library <span class="library-tab-count"><?= $libraryCount ?></span>
            </a>
            <a class="library-tab <?= $isWishlist ? 'active' : '' ?>" href="<?= $link->url('library.wishlist') ?>"
                <?= $isWishlist ? 'aria-current="page"' : '' ?>>
                Wishlist <span class="library-tab-count"><?= $wishlistCount ?></span>
            </a>
        </nav>

        <?php if (!$isWishlist && !empty($entries)) : ?>
            <?php // Filter je skrytý (hidden), kým ho nezapne JavaScript – bez JS by tlačidlá nič nerobili. ?>
            <div class="status-filter" role="group" aria-label="Filter by status" hidden>
                <button type="button" class="status-filter-button active" data-status="">
                    All <span class="library-tab-count"><?= count($entries) ?></span>
                </button>
                <?php foreach (UserGame::STATUSES as $status => $label) : ?>
                    <?php if ($status !== UserGame::WISHLIST) : ?>
                        <button type="button" class="status-filter-button" data-status="<?= e($status) ?>">
                            <?= e($label) ?> <span class="library-tab-count"><?= $statusCounts[$status] ?? 0 ?></span>
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($entries)) : ?>
            <p class="empty-state">
                <?= $isWishlist ? 'Your wishlist is empty.' : 'Your library is empty.' ?>
                Find games in the <a class="text-link" href="<?= $link->url('game.index') ?>">Game Catalog</a>
                and add them from the game detail.
            </p>
        <?php else : ?>
            <div class="game-grid library-grid">
                <?php foreach ($entries as $libraryEntry) : ?>
                    <?php $game = $libraryEntry->getGame(); ?>
                    <?php if ($game !== null) : ?>
                        <div class="library-item" data-status="<?= e($libraryEntry->getStatus()) ?>">
                            <?php // Karta s $libraryEntry ukáže štítok so stavom a časom hrania. ?>
                            <?php require __DIR__ . '/../Game/_card.view.php'; ?>

                            <?php if ($isWishlist) : ?>
                                <div class="library-actions">
                                    <form method="post" action="<?= $link->url('library.save') ?>">
                                        <input type="hidden" name="game_id" value="<?= $game->getId() ?>">
                                        <input type="hidden" name="status" value="backlog">
                                        <input type="hidden" name="return" value="wishlist">
                                        <button type="submit" class="button button-primary button-small">
                                            Move to library
                                        </button>
                                    </form>
                                    <form method="post" action="<?= $link->url('library.remove') ?>">
                                        <input type="hidden" name="game_id" value="<?= $game->getId() ?>">
                                        <input type="hidden" name="return" value="wishlist">
                                        <button type="submit" class="button button-outline button-small">Remove</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php if (!$isWishlist) : ?>
                <p class="empty-state library-filter-empty" hidden>No games with this status.</p>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>
