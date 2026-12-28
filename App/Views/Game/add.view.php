<?php

/** @var \App\Models\Game $game */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \App\Models\Genre[] $genres */
/** @var int[] $selectedGenreIds */
?>

<main id="main-content" class="page-shell">
    <section class="section-block" aria-labelledby="add-game-title">
        <div class="section-heading">
            <div>
                <h1 id="add-game-title">Add a new game</h1>
            </div>
        </div>

        <div class="game-form-panel">
            <?php require __DIR__ . '/_form.view.php'; ?>
        </div>
    </section>
</main>
