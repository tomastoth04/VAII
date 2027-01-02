<?php

/** @var \App\Models\Genre[] $genres */
/** @var \Framework\Support\LinkGenerator $link */
?>

<main id="main-content" class="page-shell">
    <section class="section-block" aria-labelledby="manage-genre-title">
        <div class="section-heading">
            <div>
                <h1 id="manage-genre-title">Manage genres</h1>
            </div>
            <a class="button button-primary" href="<?= $link->url('genre.add') ?>">+ Add Genre</a>
        </div>

        <?php if (empty($genres)) : ?>
            <p class="empty-state">No genres yet. Add the first genre to get started.</p>
        <?php else : ?>
            <section aria-labelledby="genre-list-title">
                <div class="results-heading">
                    <div>
                        <h2 id="genre-list-title">Genres</h2>
                        <p>
                            <span class="manage-count"><?= count($genres) ?></span>
                            genres currently stored in the database.
                        </p>
                    </div>
                </div>

                <div class="manage-list">
                    <?php foreach ($genres as $genre) : ?>
                        <div class="manage-row">
                            <div class="manage-row-info">
                                <h3><?= e($genre->getName()) ?></h3>
                                <?php if ($genre->getDescription()) : ?>
                                    <p class="game-meta"><?= e($genre->getDescription()) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="manage-row-actions">
                                <a class="button button-outline button-small"
                                   href="<?= $link->url('genre.edit', ['id' => $genre->getId()]) ?>">Edit</a>
                                <form class="delete-form" method="post" action="<?= $link->url('genre.delete') ?>"
                                      data-confirm="Delete genre <?= e($genre->getName()) ?>?">
                                    <input type="hidden" name="id" value="<?= $genre->getId() ?>">
                                    <button class="button button-danger button-small" type="submit">Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </section>
</main>
