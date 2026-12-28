<?php

/** @var \App\Models\Game $game */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Genre[] $genres */
/** @var int[] $selectedGenreIds */
/** @var array<int, array{average: float, count: int}> $ratings Hodnotenia podľa ID hry (pre náhľad karty). */
?>

<main id="main-content" class="page-shell">
    <section class="section-block" aria-labelledby="edit-game-title">
        <div class="section-heading">
            <div>
                <h1 id="edit-game-title">Edit game</h1>
            </div>
        </div>

        <div class="game-form-panel">
            <div class="edit-game-preview">
                <?php require __DIR__ . '/_card.view.php'; ?>
            </div>

            <?php require __DIR__ . '/_form.view.php'; ?>
        </div>
    </section>
</main>
