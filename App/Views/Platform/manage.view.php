<?php

/** @var \App\Models\Platform[] $platforms */
/** @var \Framework\Support\LinkGenerator $link */
?>

<main id="main-content" class="page-shell">
    <section class="section-block" aria-labelledby="manage-platform-title">
        <div class="section-heading">
            <div>
                <h1 id="manage-platform-title">Manage platforms</h1>
            </div>
            <a class="button button-primary" href="<?= $link->url('platform.add') ?>">+ Add Platform</a>
        </div>

        <?php if (empty($platforms)) : ?>
            <p class="empty-state">No platforms yet. Add the first platform to get started.</p>
        <?php else : ?>
            <section aria-labelledby="platform-list-title">
                <div class="results-heading">
                    <div>
                        <h2 id="platform-list-title">Platforms</h2>
                        <p>
                            <span class="manage-count"><?= count($platforms) ?></span>
                            platforms currently stored in the database.
                        </p>
                    </div>
                </div>

                <div class="manage-list">
                    <?php foreach ($platforms as $platform) : ?>
                        <div class="manage-row">
                            <div class="manage-row-info">
                                <h3><?= e($platform->getName()) ?></h3>
                            </div>
                            <div class="manage-row-actions">
                                <a class="button button-outline button-small"
                                   href="<?= $link->url('platform.edit', ['id' => $platform->getId()]) ?>">Edit</a>
                                <form class="delete-form" method="post" action="<?= $link->url('platform.delete') ?>"
                                      data-confirm="Delete platform <?= e($platform->getName()) ?>?">
                                    <input type="hidden" name="id" value="<?= $platform->getId() ?>">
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
