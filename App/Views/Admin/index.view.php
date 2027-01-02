<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
/** @var \App\Models\User[] $users */
?>

<main id="main-content" class="page-shell">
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
                        <?php if ($account->getId() === $user->getId()) : ?>
                            <td><span class="tag"><?= e($account->getRole()) ?> (you)</span></td>
                        <?php else : ?>
                            <td>
                                <form class="role-form" method="post" action="<?= $link->url('admin.updateRole') ?>">
                                    <input type="hidden" name="id" value="<?= $account->getId() ?>">
                                    <label class="visually-hidden" for="role-<?= $account->getId() ?>">
                                        Role of <?= e($account->getUsername()) ?>
                                    </label>
                                    <select id="role-<?= $account->getId() ?>" name="role">
                                        <?php foreach (\App\Models\User::ROLES as $role) : ?>
                                            <?php $selected = $account->getRole() === $role ? 'selected' : ''; ?>
                                            <option value="<?= e($role) ?>" <?= $selected ?>>
                                                <?= e($role) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="button button-quiet button-small">Save</button>
                                </form>
                            </td>
                        <?php endif; ?>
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
