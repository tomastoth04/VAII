<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Class Genre
 *
 * Žáner hry (napr. Action, RPG). S hrami je prepojený väzbou M:N cez spojovaciu tabuľku game_genres.
 * Spravuje ho kurátor alebo admin (GenreController).
 *
 * @package App\Models
 */
class Genre extends Model
{
    /** Najväčšia dĺžka názvu žánru (stĺpec VARCHAR(100)). */
    public const MAX_NAME_LENGTH = 100;

    /** Najväčšia dĺžka popisu žánru. */
    public const MAX_DESCRIPTION_LENGTH = 5000;

    protected static ?string $tableName = 'genres';

    /** Polia, ktoré smie nastaviť setFromRequest() z formulára žánru. */
    protected static ?array $fillable = ['name', 'description', 'added_at'];

    protected ?int $id = null;
    protected string $name = '';
    protected ?string $description = null;
    protected string $added_at = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getAddedAt(): string
    {
        return $this->added_at;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function setAddedAt(string $added_at): void
    {
        $this->added_at = $added_at;
    }
}
