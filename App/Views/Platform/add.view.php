<?php

/** @var \App\Models\Platform $platform */
/** @var \Framework\Support\LinkGenerator $link */
?>

<main id="main-content" class="page-shell">
    <section class="section-block" aria-labelledby="add-platform-title">
        <div class="section-heading">
            <div>
                <h1 id="add-platform-title">Add a new platform</h1>
            </div>
        </div>

        <div class="form-panel">
            <?php require __DIR__ . '/_form.view.php'; ?>
        </div>
    </section>
</main>
