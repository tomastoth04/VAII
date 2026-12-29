<?php

namespace App\Models;

use Framework\Core\IIdentity;
use Framework\Core\Model;

class User extends Model implements IIdentity
{
    /** Povolené znaky a dĺžka používateľského mena – používa server (preg_match) aj formulár (pattern). */
    public const USERNAME_PATTERN = '[A-Za-z0-9._\-]{3,50}';

    /** Najväčšia dĺžka používateľského mena (stĺpec VARCHAR(50)). */
    public const USERNAME_MAX_LENGTH = 50;

    /** Najväčšia dĺžka e-mailu (stĺpec VARCHAR(100)). */
    public const EMAIL_MAX_LENGTH = 100;

    /** Minimálna dĺžka hesla. */
    public const MIN_PASSWORD_LENGTH = 6;

    /** Začiatok názvu súborov profilových obrázkov (avatar-….jpg) pre ImageUpload::store() a delete(). */
    public const AVATAR_FILE_PREFIX = 'avatar';

    public const ROLES = ['user', 'curator', 'admin'];
    protected static ?string $tableName = 'users';
    protected static ?array $fillable = ['username', 'email'];
    protected ?int $id = null;
    protected string $username = '';
    protected string $email = '';
    protected string $password_hash = '';
    protected string $role = 'user';
    protected string $created_at = '';
    // Avatar a obľúbené nie sú vo $fillable – nastavuje ich ProfileController po kontrole (nie registrácia).
    protected ?string $avatar = null;
    protected ?int $favorite_game_id = null;
    protected ?int $favorite_genre_id = null;
    protected ?int $favorite_platform_id = null;

    public function getName(): string
    {
        return $this->username;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getCreatedAt(): string
    {
        return $this->created_at;
    }

    public function setPassword(string $password): void
    {
        // algo: PASSWORD_DEFAULT is used to ensure that the password is hashed
        // using the current best algorithm available in PHP
        $this->password_hash = password_hash($password, PASSWORD_DEFAULT);
    }

    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password_hash);
    }

    public function setUsername(string $username): void
    {
        $this->username = $username;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function setRole(string $role): void
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new \InvalidArgumentException("Invalid role: $role");
        }
        $this->role = $role;
    }

    public function setCreatedAt(string $created_at): void
    {
        $this->created_at = $created_at;
    }

    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    public function setAvatar(?string $avatar): void
    {
        $this->avatar = $avatar;
    }

    public function getFavoriteGameId(): ?int
    {
        return $this->favorite_game_id;
    }

    public function setFavoriteGameId(?int $favorite_game_id): void
    {
        $this->favorite_game_id = $favorite_game_id;
    }

    public function getFavoriteGenreId(): ?int
    {
        return $this->favorite_genre_id;
    }

    public function setFavoriteGenreId(?int $favorite_genre_id): void
    {
        $this->favorite_genre_id = $favorite_genre_id;
    }

    public function getFavoritePlatformId(): ?int
    {
        return $this->favorite_platform_id;
    }

    public function setFavoritePlatformId(?int $favorite_platform_id): void
    {
        $this->favorite_platform_id = $favorite_platform_id;
    }


    /**
     * Vráti obľúbenú hru používateľa. Profil zobrazuje jedného používateľa, preto stačí getOne().
     *
     * @return Game|null Hra, alebo null, ak ju nevybral (alebo ju kurátor zmazal – ON DELETE SET NULL).
     */
    public function getFavoriteGame(): ?Game
    {
        if ($this->favorite_game_id === null) {
            return null;
        }
        return Game::getOne($this->favorite_game_id);
    }


    /**
     * Vráti obľúbený žáner používateľa.
     *
     * @return Genre|null Žáner, alebo null, ak ho nevybral (alebo bol zmazaný).
     */
    public function getFavoriteGenre(): ?Genre
    {
        if ($this->favorite_genre_id === null) {
            return null;
        }
        return Genre::getOne($this->favorite_genre_id);
    }


    /**
     * Vráti obľúbenú platformu používateľa.
     *
     * @return Platform|null Platforma, alebo null, ak ju nevybral (alebo bola zmazaná).
     */
    public function getFavoritePlatform(): ?Platform
    {
        if ($this->favorite_platform_id === null) {
            return null;
        }
        return Platform::getOne($this->favorite_platform_id);
    }


    /**
     * Nájde používateľa podľa používateľského mena.
     *
     * Meno sa do SQL dopytu neskladá ako text, ale posiela sa databáze oddelene
     * ako parameter pripraveného dopytu (prepared statement), takže dopyt je
     * chránený pred SQL injection. Keďže stĺpec username je UNIQUE, dopyt vráti
     * najviac jeden záznam.
     *
     * @param string $username Používateľské meno, ktoré hľadáme.
     * @return User|null Nájdený používateľ, alebo null, ak taký neexistuje.
     */
    public static function findByUsername(string $username): ?User
    {
        return self::getAll('username = ?', [$username])[0] ?? null;
    }

    public static function findByEmail(string $email): ?User
    {
        return self::getAll('email = ?', [$email])[0] ?? null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function canManageCatalog(): bool
    {
        return in_array($this->role, ['curator', 'admin'], true);
    }

    /**
     * Či smie moderovať recenzie, teda mazať aj cudzie recenzie (kurátor a admin).
     *
     * Zatiaľ sú to tie isté roly ako pri správe katalógu, ale samostatná metóda umožní pravidlo
     * neskôr zmeniť bez toho, aby sa zmenila správa katalógu.
     */
    public function canModerateReviews(): bool
    {
        return $this->canManageCatalog();
    }
}
