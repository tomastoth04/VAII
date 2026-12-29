<?php

/**
 * Profilový obrázok používateľa – spoločný pre hlavičku, recenzie, screenshoty a profil (vkladá sa cez require).
 *
 * Obrázok sa ukladá v pôvodnom tvare; na štvorec (kruh) ho oreže CSS (aspect-ratio + object-fit: cover).
 * Ak používateľ obrázok nemá, zobrazí sa kruh s prvým písmenom jeho mena.
 *
 * Očakáva premenné z pohľadu, ktorý ho vkladá:
 * @var \App\Models\User|null $avatarUser Používateľ; null = neznámy (zobrazí sa „?“).
 * @var string $avatarSize Veľkosť: "small" (hlavička), "medium" (recenzie) alebo "large" (profil).
 * @var \Framework\Support\LinkGenerator $link
 */

$avatarFile = $avatarUser?->getAvatar();
$avatarInitial = mb_strtoupper(mb_substr($avatarUser?->getUsername() ?? '?', 0, 1));
?>
<?php if ($avatarFile !== null) : ?>
    <?php // alt je prázdny – meno je vždy hneď vedľa obrázka, čítačka obrazovky by ho inak čítala dvakrát. ?>
    <img class="avatar avatar-<?= e($avatarSize) ?>" alt=""
         src="<?= $link->asset(\App\Configuration::UPLOAD_URL . $avatarFile) ?>">
<?php else : ?>
    <span class="avatar avatar-<?= e($avatarSize) ?>" aria-hidden="true"><?= e($avatarInitial) ?></span>
<?php endif; ?>
