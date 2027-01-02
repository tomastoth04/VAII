<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Recenzia hry – hodnotenie 1–10 a nepovinný text od jedného používateľa.
 *
 * Vzťahy: Game 1:N Review (game_id) a User 1:N Review (user_id). Jeden používateľ má k jednej hre
 * najviac jednu recenziu (UNIQUE (game_id, user_id) v databáze).
 */
class Review extends Model
{
    public const MIN_RATING = 1;
    public const MAX_RATING = 10;
    public const MAX_CONTENT_LENGTH = 2000;

    protected static ?string $tableName = 'reviews';

    /**
     * Z formulára sa cez setFromRequest() smie nastaviť len text. Hodnotenie sa nastavuje cez setRating()
     * (setFromRequest() zapisuje priamo do atribútov a kontrolu rozsahu by obišiel) a game_id / user_id
     * nastavuje kód – inak by si útočník mohol cez F12 doplniť user_id a písať recenzie v mene iných.
     */
    protected static ?array $fillable = ['content'];
    protected ?int $id = null;
    protected int $game_id = 0;
    protected int $user_id = 0;
    protected int $rating = 0;
    protected ?string $content = null;
    protected string $created_at = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGameId(): int
    {
        return $this->game_id;
    }

    public function getUserId(): int
    {
        return $this->user_id;
    }

    public function getRating(): int
    {
        return $this->rating;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function getCreatedAt(): string
    {
        return $this->created_at;
    }

    public function setGameId(int $game_id): void
    {
        $this->game_id = $game_id;
    }

    public function setUserId(int $user_id): void
    {
        $this->user_id = $user_id;
    }


    /**
     * Nastaví hodnotenie a overí, že je v povolenom rozsahu.
     *
     * @param int $rating Hodnotenie od MIN_RATING do MAX_RATING.
     * @throws \InvalidArgumentException Ak je hodnotenie mimo rozsahu.
     */
    public function setRating(int $rating): void
    {
        if ($rating < self::MIN_RATING || $rating > self::MAX_RATING) {
            throw new \InvalidArgumentException(
                "Rating must be between " . self::MIN_RATING . " and " . self::MAX_RATING
            );
        }
        $this->rating = $rating;
    }

    public function setContent(?string $content): void
    {
        $this->content = $content;
    }

    public function setCreatedAt(string $created_at): void
    {
        $this->created_at = $created_at;
    }


    /**
     * Vráti autora recenzie.
     *
     * getOneRelated() načíta autorov všetkých recenzií z toho istého výsledku getAll() jedným SQL dotazom,
     * takže výpis N recenzií nespustí N dotazov na tabuľku users.
     *
     * @return User|null Autor, alebo null, ak používateľ neexistuje.
     */
    public function getAuthor(): ?User
    {
        return $this->getOneRelated(User::class, 'user_id');
    }


    /**
     * Vráti hru, ku ktorej recenzia patrí (zobrazuje sa na profile autora).
     * getOneRelated() načíta hry všetkých recenzií z toho istého výsledku getAll() jedným SQL dotazom.
     *
     * @return Game|null Hra, alebo null, ak neexistuje.
     */
    public function getGame(): ?Game
    {
        return $this->getOneRelated(Game::class, 'game_id');
    }


    /**
     * Či smie daný používateľ túto recenziu zmazať – autor recenzie, alebo správca katalógu (kurátor, admin).
     *
     * Pravidlo je na jednom mieste: používa ho kontrolér (skutočná ochrana) aj pohľad (či zobraziť tlačidlo).
     *
     * @param User $user Prihlásený používateľ.
     * @return bool True, ak smie recenziu zmazať.
     */
    public function canBeDeletedBy(User $user): bool
    {
        return $this->user_id === $user->getId() || $user->canManageCatalog();
    }


    /**
     * Vráti všetky recenzie hry, najnovšie ako prvé (pri rovnakom dátume podľa ID).
     *
     * @param int $gameId ID hry.
     * @return Review[] Recenzie hry; prázdne pole, ak žiadne nemá.
     */
    public static function findForGame(int $gameId): array
    {
        return self::getAll('game_id = ?', [$gameId], 'created_at DESC, id DESC');
    }


    /**
     * Nájde recenziu konkrétneho používateľa ku konkrétnej hre (podľa nej sa rozhodne, či ponúknuť
     * napísanie novej recenzie alebo úpravu existujúcej).
     *
     * @param int $gameId ID hry.
     * @param int $userId ID používateľa.
     * @return Review|null Recenzia, alebo null, ak ju používateľ k hre ešte nenapísal.
     */
    public static function findByGameAndUser(int $gameId, int $userId): ?Review
    {
        return self::getAll('game_id = ? AND user_id = ?', [$gameId, $userId])[0] ?? null;
    }


    /**
     * Vráti recenzie používateľa (záložka Reviews na jeho profile), najnovšie hore.
     *
     * @param int $userId ID autora.
     * @return Review[] Recenzie používateľa; prázdne pole, ak žiadne nenapísal.
     */
    public static function findForUser(int $userId): array
    {
        return self::getAll('user_id = ?', [$userId], 'created_at DESC, id DESC');
    }


    /**
     * Vráti priemerné hodnotenie a počet recenzií pre všetky hry jedným SQL dotazom (GROUP BY).
     * Hry bez recenzií vo výsledku nie sú.
     *
     * @return array<int, array{average: float, count: int}> Kľúč = ID hry.
     */
    public static function getRatingSummaries(): array
    {
        $rows = self::executeRawSQL(
            'SELECT game_id, AVG(rating) AS average, COUNT(*) AS review_count
             FROM reviews
             GROUP BY game_id'
        );

        $summaries = [];
        foreach ($rows as $row) {
            $summaries[(int)$row['game_id']] = [
                'average' => (float)$row['average'],
                'count' => (int)$row['review_count'],
            ];
        }
        return $summaries;
    }
}
