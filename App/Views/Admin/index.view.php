<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
/** @var \App\Models\User[] $users */
?>

<main id="main-content" class="page-shell manage-page">
    <section class="section-block" aria-labelledby="manage-users-title">
        <div class="section-heading">
            <div>
                <h1 id="manage-users-title">Manage users</h1>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Role</th>
                    <th scope="col">Username</th>
                    <th scope="col">Email</th>
                    <th scope="col">Created At</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $account) : ?>
                    <tr>
                        <td><?= e($account->getId()) ?></td>
                        <td><?= e($account->getRole()) ?></td>
                        <td><?= e($account->getUsername()) ?></td>
                        <td><?= e($account->getEmail()) ?></td>
                        <td><?= e($account->getCreatedAt()) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>