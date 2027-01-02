<?php

namespace App\Models;

use Framework\Core\IIdentity;
use Framework\Core\Model;

/**
 * Class User
 *
 * Registrovaný používateľ: prihlasovacie údaje, rola (user, curator, admin), profilový obrázok a obľúbená
 * hra, žáner a platforma. Implementuje IIdentity, takže ho framework po prihlásení uchováva ako identitu
 * prihláseného používateľa ($this->user->getIdentity()).
 *
 * Vzťahy: User 1:N Review, User 1:N GameImage, User M:N Game cez UserGame a nepovinne User N:1 Game / Genre /
 * Platform (obľúbené).
 *
 * @package App\Models
 */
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

    /** Povolené role používateľa (hodnoty stĺpca role v databáze). */
    public const ROLES = ['user', 'curator', 'admin'];

    protected static ?string $tableName = 'users';

    /** Pri registrácii smie setFromRequest() nastaviť len meno a e-mail – rolu ani heslo nie (mass assignment). */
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

    /**
     * Meno zobrazované v aplikácii (napr. v hlavičke) – vyžaduje ho rozhranie IIdentity.
     *
     * @return string Používateľské meno.
     */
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


    /**
     * Uloží heslo ako hash – samotné heslo sa nikde neukladá.
     *
     * password_hash() pridá k heslu náhodnú soľ, takže dve rovnaké heslá majú rôzny hash. PASSWORD_DEFAULT
     * je vždy najlepší algoritmus, ktorý PHP ponúka (teraz bcrypt).
     *
     * @param string $password Heslo v čitateľnej podobe (z formulára).
     */
    public function setPassword(string $password): void
    {
        $this->password_hash = password_hash($password, PASSWORD_DEFAULT);
    }


    /**
     * Overí zadané heslo voči uloženému hashu (pri prihlásení).
     *
     * @param string $password Heslo zadané pri prihlásení.
     * @return bool True, ak heslo sedí.
     */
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


    /**
     * Nastaví rolu používateľa – povolené sú len hodnoty z ROLES.
     *
     * @param string $role Rola (user, curator alebo admin).
     * @throws \InvalidArgumentException Ak rola nie je povolená.
     */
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


    /**
     * Nájde používateľa podľa e-mailu (registrácia kontroluje, či e-mail už nie je použitý).
     *
     * @param string $email E-mail, ktorý hľadáme.
     * @return User|null Nájdený používateľ, alebo null, ak taký neexistuje.
     */
    public static function findByEmail(string $email): ?User
    {
        return self::getAll('email = ?', [$email])[0] ?? null;
    }


    /**
     * Zistí, či je používateľ administrátor (správa používateľov a ich rolí).
     *
     * @return bool True pre rolu admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }


    /**
     * Zistí, či smie spravovať katalóg (hry, žánre, platformy) a mazať cudzie recenzie a screenshoty.
     *
     * @return bool True pre roly curator a admin.
     */
    public function canManageCatalog(): bool
    {
        return in_array($this->role, ['curator', 'admin'], true);
    }
}
