<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Class GameImage
 *
 * Screenshot hry nahraný používateľom (záložka Screenshots v detaile hry). Súbor je v priečinku uploads,
 * v databáze je len jeho názov.
 *
 * Vzťahy: Game 1:N GameImage a User 1:N GameImage (autor).
 *
 * @package App\Models
 */
class GameImage extends Model
{
    /** Začiatok názvu súborov screenshotov (screenshot-….jpg) pre ImageUpload::store() a delete(). */
    public const SCREENSHOT_FILE_PREFIX = 'screenshot';

    /** Najväčšia dĺžka popisu screenshotu (stĺpec VARCHAR(255)). */
    public const MAX_DESCRIPTION_LENGTH = 255;

    protected static ?string $tableName = 'game_images';

    /** Nič sa nenastavuje hromadne cez setFromRequest() – všetky hodnoty nastavuje controller cez settery. */
    protected static ?array $fillable = [];

    protected ?int $id = null;
    protected int $game_id = 0;
    protected int $user_id = 0;
    protected string $file_name = '';
    protected ?string $description = null;
    protected string $uploaded_at = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGameId(): int
    {
        return $this->game_id;
    }

    public function setGameId(int $game_id): void
    {
        $this->game_id = $game_id;
    }

    public function getUserId(): int
    {
        return $this->user_id;
    }

    public function setUserId(int $user_id): void
    {
        $this->user_id = $user_id;
    }

    public function getFileName(): string
    {
        return $this->file_name;
    }

    public function setFileName(string $file_name): void
    {
        $this->file_name = $file_name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getUploadedAt(): string
    {
        return $this->uploaded_at;
    }

    public function setUploadedAt(string $uploaded_at): void
    {
        $this->uploaded_at = $uploaded_at;
    }


    /**
     * Vráti autora screenshotu.
     *
     * getOneRelated() načíta autorov všetkých screenshotov z toho istého výsledku getAll() jedným SQL dotazom.
     *
     * @return User|null Autor, alebo null, ak neexistuje.
     */
    public function getAuthor(): ?User
    {
        return $this->getOneRelated(User::class, 'user_id');
    }


    /**
     * Vráti hru, ku ktorej screenshot patrí (zobrazuje sa na profile autora).
     * getOneRelated() načíta hry všetkých screenshotov z toho istého výsledku getAll() jedným SQL dotazom.
     *
     * @return Game|null Hra, alebo null, ak neexistuje.
     */
    public function getGame(): ?Game
    {
        return $this->getOneRelated(Game::class, 'game_id');
    }


    /**
     * Zistí, či smie používateľ screenshot zmazať: autor, alebo správca katalógu (kurátor, admin).
     *
     * @param User $user Prihlásený používateľ.
     * @return bool True, ak smie screenshot zmazať.
     */
    public function canBeDeletedBy(User $user): bool
    {
        return $this->user_id === $user->getId() || $user->canManageCatalog();
    }


    /**
     * Vráti screenshoty hry, najnovšie hore.
     *
     * @param int $gameId ID hry.
     * @return GameImage[] Screenshoty hry; prázdne pole, ak žiadne nemá.
     */
    public static function findForGame(int $gameId): array
    {
        return self::getAll('game_id = ?', [$gameId], 'uploaded_at DESC, id DESC');
    }


    /**
     * Vráti screenshoty používateľa (záložka Screenshots na jeho profile), najnovšie hore.
     *
     * @param int $userId ID autora.
     * @return GameImage[] Screenshoty používateľa; prázdne pole, ak žiadne nenahral.
     */
    public static function findForUser(int $userId): array
    {
        return self::getAll('user_id = ?', [$userId], 'uploaded_at DESC, id DESC');
    }
}
