<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Hra v katalógu.
 *
 * Vzťahy: Game M:N Genre (cez spojovaciu tabuľku game_genres) a Game 1:N Review.
 */
class Game extends Model
{
    /** Najväčšia dĺžka názvu, vývojára a vydavateľa (stĺpce VARCHAR(255)). */
    public const MAX_TEXT_LENGTH = 255;

    /** Najväčšia dĺžka popisu hry. */
    public const MAX_DESCRIPTION_LENGTH = 5000;

    /** Najväčšia povolená veľkosť coveru v bajtoch (2 MB). */
    public const MAX_COVER_SIZE = 2 * 1024 * 1024;

    /** Povolené typy coveru (MIME typ podľa obsahu súboru => prípona). */
    public const COVER_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    protected static ?string $tableName = 'games';

    /** Atribúty, ktoré smie nastaviť setFromRequest() z formulára hry. */
    protected static ?array $fillable = [
        'title',
        'description',
        'release_date',
        'developer',
        'publisher',
        'added_at',
    ];

    protected ?int $id = null;
    protected string $title = '';
    protected ?string $description = null;
    protected ?string $release_date = null;
    protected ?string $developer = null;
    protected ?string $publisher = null;
    protected string $added_at = '';
    protected ?string $cover_image = null;


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getReleaseDate(): ?string
    {
        return $this->release_date;
    }

    public function getDeveloper(): ?string
    {
        return $this->developer;
    }

    public function getPublisher(): ?string
    {
        return $this->publisher;
    }

    public function getCoverImage(): ?string
    {
        return $this->cover_image;
    }

    public function getAddedAt(): string
    {
        return $this->added_at;
    }


    /**
     * Vráti žánre hry ako objekty (napr. na výpis ich názvov).
     *
     * Jeden SQL dotaz: vnorený SELECT vyberie z game_genres ID žánrov tejto hry a vonkajší dotaz k nim
     * načíta celé žánre. ID hry sa posiela ako parameter (ochrana proti SQL injection).
     *
     * @return Genre[] Žánre hry zoradené podľa názvu; prázdne pole, ak hra ešte nie je uložená.
     */
    public function getGenres(): array
    {
        if ($this->id === null) {
            return [];
        }
        return Genre::getAll(
            'id IN (SELECT genre_id FROM game_genres WHERE game_id = ?)',
            [$this->id],
            'name ASC'
        );
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function setReleaseDate(?string $releaseDate): void
    {
        $this->release_date = $releaseDate;
    }

    public function setDeveloper(?string $developer): void
    {
        $this->developer = $developer;
    }

    public function setPublisher(?string $publisher): void
    {
        $this->publisher = $publisher;
    }

    public function setCoverImage(?string $coverImage): void
    {
        $this->cover_image = $coverImage;
    }

    public function setAddedAt(string $addedAt): void
    {
        $this->added_at = $addedAt;
    }

    /**
     * Vráti ID žánrov hry (napr. na zaškrtnutie checkboxov vo formulári alebo do data-genres v katalógu).
     *
     * Ak hra ešte nemá ID (nie je uložená), vráti prázdne pole. Inak načíta z game_genres všetky
     * genre_id patriace k hre a prevedie ich na celé čísla.
     *
     * @return int[] ID žánrov hry.
     */
    public function getGenreIds(): array
    {
        if ($this->id === null) {
            return [];
        }

        $rows = self::executeRawSQL(
            'SELECT genre_id FROM game_genres WHERE game_id = :game_id',
            ['game_id' => $this->id]
        );

        return array_map(
            fn($row) => (int)$row['genre_id'],
            $rows
        );
    }

    /**
     * Nastaví žánre hry – nahradí všetky doterajšie väzby v game_genres novými.
     *
     * Postup:
     * Overí, či je hra uložená (bez ID nie je k čomu žánre priradiť).
     * Odstráni všetky staré väzby hry.
     * Vyčistí prijaté ID žánrov:
     * - prevedie ich na celé čísla,
     * - odstráni neplatné hodnoty,
     * - odstráni duplicity.
     * Vloží nové väzby do game_genres
     *
     * @param int[] $genreIds Pole ID žánrov, ktoré sa majú priradiť hre.
     * @throws \LogicException Ak hra ešte nemá ID (t.j. nebola uložená).
     */
    public function syncGenres(array $genreIds): void
    {
        if ($this->id === null) {
            throw new \LogicException('Game must be saved before assigning genres.');
        }

        // Odstránenie starých prepojení
        self::executeRawSQL(
            'DELETE FROM game_genres WHERE game_id = :game_id',
            ['game_id' => $this->id]
        );

        // Odstránenie duplicitných a neplatných ID
        $genreIds = array_unique(
            array_filter(
                array_map('intval', $genreIds),
                fn($id) => $id > 0
            )
        );

        // Vytvorenie nových prepojení
        foreach ($genreIds as $genreId) {
            self::executeRawSQL(
                'INSERT INTO game_genres (game_id, genre_id)
             VALUES (:game_id, :genre_id)',
                [
                    'game_id' => $this->id,
                    'genre_id' => $genreId
                ]
            );
        }
    }

    /**
     * Vráti najlepšie hodnotené hry (podľa priemeru hodnotení z recenzií) jedným SQL dotazom.
     *
     * WHERE: len hry, ktoré majú aspoň jednu recenziu.
     * ORDER BY: korelovaný poddotaz – priemer recenzií sa vypočíta pre každú hru zvlášť (games.id odkazuje
     * na práve triedenú hru z vonkajšieho dotazu); pri rovnakom priemere rozhoduje názov.
     * Hodnoty v SQL sú pevne v kóde (nie od používateľa), preto netreba parametre s "?".
     *
     * @param int $limit Najväčší počet vrátených hier.
     * @return Game[] Hry zoradené od najlepšie hodnotenej; prázdne pole, ak žiadna hra nemá recenziu.
     */
    public static function getTopRated(int $limit): array
    {
        return self::getAll(
            'id IN (SELECT game_id FROM reviews)',
            [],
            '(SELECT AVG(rating) FROM reviews WHERE reviews.game_id = games.id) DESC, title ASC',
            $limit
        );
    }
}
