<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Class UserGame
 *
 * Hra v osobnom zozname používateľa (stránka My Library) so stavom a nepovinným časom hrania.
 * Stav "wishlist" znamená hru, ktorú používateľ ešte nemá – zobrazuje sa v samostatnej záložke Wishlist,
 * ostatné stavy tvoria knižnicu. Jedna hra je u používateľa najviac raz (UNIQUE user_id + game_id).
 *
 * Vzťahy: User 1:N UserGame a Game 1:N UserGame (spolu väzba M:N medzi používateľmi a hrami s atribútmi).
 *
 * @package App\Models
 */
class UserGame extends Model
{
    /** Stav pre hry vo wishliste (nie sú v knižnici). */
    public const WISHLIST = 'wishlist';

    /** Najväčší povolený čas hrania v hodinách. */
    public const MAX_HOURS_PLAYED = 30000;

    /** Povolené stavy: hodnota v databáze (ENUM) => text na stránke. Poradie = poradie vo výbere a filtri. */
    public const STATUSES = [
        'wishlist' => 'Wishlist',
        'backlog' => 'Backlog',
        'playing' => 'Playing',
        'completed' => 'Completed',
        'abandoned' => 'Abandoned',
    ];

    protected static ?string $tableName = 'user_games';

    /**
     * Nič sa nenastavuje hromadne cez setFromRequest(): user_id sa berie z prihlásenia, game_id z overenej hry
     * a stav aj čas hrania idú cez settery s kontrolou (ochrana pred mass assignment).
     */
    protected static ?array $fillable = [];

    protected ?int $id = null;
    protected int $user_id = 0;
    protected int $game_id = 0;
    protected string $status = 'wishlist';
    protected ?int $hours_played = null;
    protected string $added_at = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUserId(): int
    {
        return $this->user_id;
    }

    public function setUserId(int $user_id): void
    {
        $this->user_id = $user_id;
    }

    public function getGameId(): int
    {
        return $this->game_id;
    }

    public function setGameId(int $game_id): void
    {
        $this->game_id = $game_id;
    }

    public function getStatus(): string
    {
        return $this->status;
    }


    /**
     * Nastaví stav hry. Kontroluje kľúče poľa STATUSES (hodnoty v databáze), nie texty na stránke.
     *
     * @param string $status Jeden z kľúčov UserGame::STATUSES (napr. "playing").
     * @throws \InvalidArgumentException Ak stav nie je povolený.
     */
    public function setStatus(string $status): void
    {
        if (!array_key_exists($status, self::STATUSES)) {
            throw new \InvalidArgumentException("Invalid status: $status");
        }
        $this->status = $status;
    }


    /**
     * Vráti text stavu na zobrazenie (napr. "Playing" pre stav "playing").
     *
     * @return string Text stavu z UserGame::STATUSES.
     */
    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status];
    }

    public function getHoursPlayed(): ?int
    {
        return $this->hours_played;
    }


    /**
     * Nastaví čas hrania v hodinách; null = nezadaný.
     *
     * @param int|null $hoursPlayed Počet hodín (0 až MAX_HOURS_PLAYED) alebo null.
     * @throws \InvalidArgumentException Ak je čas záporný alebo väčší ako MAX_HOURS_PLAYED.
     */
    public function setHoursPlayed(?int $hoursPlayed): void
    {
        if ($hoursPlayed !== null && ($hoursPlayed < 0 || $hoursPlayed > self::MAX_HOURS_PLAYED)) {
            throw new \InvalidArgumentException("Invalid hours played: $hoursPlayed");
        }
        $this->hours_played = $hoursPlayed;
    }

    public function getAddedAt(): string
    {
        return $this->added_at;
    }

    public function setAddedAt(string $added_at): void
    {
        $this->added_at = $added_at;
    }


    /**
     * Vráti hru, ku ktorej záznam patrí.
     *
     * getOneRelated() načíta hry všetkých záznamov z toho istého výsledku getAll() jedným SQL dotazom,
     * takže zoznam knižnice nerobí samostatný dotaz pre každú hru.
     *
     * @return Game|null Hra, alebo null, ak neexistuje.
     */
    public function getGame(): ?Game
    {
        return $this->getOneRelated(Game::class, 'game_id');
    }


    /**
     * Nájde záznam konkrétnej hry v zozname konkrétneho používateľa (napr. pre detail hry).
     *
     * @param int $userId ID používateľa.
     * @param int $gameId ID hry.
     * @return UserGame|null Záznam, alebo null, ak hru v knižnici ani vo wishliste nemá.
     */
    public static function findByUserAndGame(int $userId, int $gameId): ?UserGame
    {
        return self::getAll('user_id = ? AND game_id = ?', [$userId, $gameId])[0] ?? null;
    }


    /**
     * Vráti knižnicu používateľa – všetky jeho hry okrem wishlistu, naposledy pridané hore.
     *
     * @param int $userId ID používateľa.
     * @return UserGame[] Záznamy knižnice.
     */
    public static function findLibrary(int $userId): array
    {
        return self::getAll('user_id = ? AND status != ?', [$userId, self::WISHLIST], 'added_at DESC, id DESC');
    }


    /**
     * Vráti wishlist používateľa, naposledy pridané hore.
     *
     * @param int $userId ID používateľa.
     * @return UserGame[] Záznamy so stavom wishlist.
     */
    public static function findWishlist(int $userId): array
    {
        return self::getAll('user_id = ? AND status = ?', [$userId, self::WISHLIST], 'added_at DESC, id DESC');
    }
}
