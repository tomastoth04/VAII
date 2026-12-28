<?php

/** @var \App\Models\Genre $genre */
/** @var \Framework\Support\LinkGenerator $link */
?>

<main id="main-content" class="page-shell">
    <section class="section-block" aria-labelledby="add-genre-title">
        <div class="section-heading">
            <div>
                <h1 id="add-genre-title">Add a new genre</h1>
            </div>
        </div>

        <div class="game-form-panel">
            <?php require __DIR__ . '/_form.view.php'; ?>
        </div>
    </section>
</main>
