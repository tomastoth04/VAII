<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Hra v katalógu.
 *
 * Vzťahy: Game M:N Genre (cez spojovaciu tabuľku game_genres), Game M:N Platform (cez game_platforms)
 * a Game 1:N Review.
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


    /**
     * Vráti platformy hry ako objekty (na výpis ich názvov na karte a v detaile hry).
     *
     * Funguje rovnako ako getGenres(), len s tabuľkou game_platforms.
     *
     * @return Platform[] Platformy hry zoradené podľa názvu; prázdne pole, ak hra ešte nie je uložená.
     */
    public function getPlatforms(): array
    {
        if ($this->id === null) {
            return [];
        }
        return Platform::getAll(
            'id IN (SELECT platform_id FROM game_platforms WHERE game_id = ?)',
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
     * Vráti ID žánrov hry (na zaškrtnutie checkboxov vo formulári a do data-genres v katalógu).
     *
     * @return int[] ID žánrov hry; prázdne pole, ak hra ešte nie je uložená.
     */
    public function getGenreIds(): array
    {
        return $this->getRelatedIds('game_genres', 'genre_id');
    }


    /**
     * Vráti ID platforiem hry (na zaškrtnutie checkboxov vo formulári a do data-platforms v katalógu).
     *
     * @return int[] ID platforiem hry; prázdne pole, ak hra ešte nie je uložená.
     */
    public function getPlatformIds(): array
    {
        return $this->getRelatedIds('game_platforms', 'platform_id');
    }


    /**
     * Nastaví žánre hry – nahradí všetky doterajšie väzby v game_genres novými.
     *
     * @param array $genreIds ID žánrov, ktoré sa majú priradiť hre (môžu prísť ako reťazce z formulára).
     * @throws \LogicException Ak hra ešte nemá ID (nebola uložená).
     */
    public function syncGenres(array $genreIds): void
    {
        $this->syncRelated('game_genres', 'genre_id', $genreIds);
    }


    /**
     * Nastaví platformy hry – nahradí všetky doterajšie väzby v game_platforms novými.
     *
     * @param array $platformIds ID platforiem, ktoré sa majú priradiť hre (môžu prísť ako reťazce z formulára).
     * @throws \LogicException Ak hra ešte nemá ID (nebola uložená).
     */
    public function syncPlatforms(array $platformIds): void
    {
        $this->syncRelated('game_platforms', 'platform_id', $platformIds);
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


    /**
     * Vráti ID záznamov prepojených s hrou cez spojovaciu tabuľku M:N – spoločný kód pre žánre a platformy.
     *
     * Názov tabuľky a stĺpca sa do SQL spája reťazcom, lebo parametre (?, :name) môžu nahradiť len hodnoty,
     * nie názvy tabuliek a stĺpcov. Je to bezpečné len preto, že metóda je súkromná a volá sa iba s pevnými
     * názvami z tejto triedy; nikdy jej nesmie prísť vstup od používateľa (SQL injection).
     * ID hry ide do dotazu ako parameter :game_id.
     *
     * @param string $table Spojovacia tabuľka (game_genres, game_platforms).
     * @param string $column Stĺpec s ID druhej strany väzby (genre_id, platform_id).
     * @return int[] ID prepojených záznamov; prázdne pole, ak hra ešte nie je uložená.
     */
    private function getRelatedIds(string $table, string $column): array
    {
        if ($this->id === null) {
            return [];
        }

        $rows = self::executeRawSQL(
            'SELECT ' . $column . ' FROM ' . $table . ' WHERE game_id = :game_id',
            ['game_id' => $this->id]
        );

        return array_map(
            fn($row) => (int)$row[$column],
            $rows
        );
    }


    /**
     * Nahradí všetky väzby hry v spojovacej tabuľke M:N novými – spoločný kód pre žánre a platformy.
     *
     * Postup: zmaže staré väzby hry; prijaté ID prevedie na celé čísla a vyhodí neplatné (0 a záporné)
     * aj duplicitné; pre každé zvyšné ID vloží nový riadok. Názvy tabuľky a stĺpca sa do SQL spájajú
     * z rovnakého dôvodu a s rovnakou podmienkou ako v getRelatedIds().
     *
     * @param string $table Spojovacia tabuľka (game_genres, game_platforms).
     * @param string $column Stĺpec s ID druhej strany väzby (genre_id, platform_id).
     * @param array $ids ID na priradenie (môžu prísť ako reťazce z formulára).
     * @throws \LogicException Ak hra ešte nemá ID (nebola uložená) – väzbu nie je k čomu pripojiť.
     */
    private function syncRelated(string $table, string $column, array $ids): void
    {
        if ($this->id === null) {
            throw new \LogicException('Game must be saved before updating ' . $table . '.');
        }

        // Odstránenie starých prepojení
        self::executeRawSQL(
            'DELETE FROM ' . $table . ' WHERE game_id = :game_id',
            ['game_id' => $this->id]
        );

        // Odstránenie duplicitných a neplatných ID
        $ids = array_unique(
            array_filter(
                array_map('intval', $ids),
                fn($id) => $id > 0
            )
        );

        // Vytvorenie nových prepojení
        foreach ($ids as $relatedId) {
            self::executeRawSQL(
                'INSERT INTO ' . $table . ' (game_id, ' . $column . ') VALUES (:game_id, :related_id)',
                [
                    'game_id' => $this->id,
                    'related_id' => $relatedId,
                ]
            );
        }
    }
}
