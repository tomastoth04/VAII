<?php

namespace App\Models;

use Framework\Core\Model;

/**
 * Class Platform
 *
 * Platforma, na ktorej je hra dostupná (napr. PC, PlayStation). S hrami je prepojená väzbou M:N
 * cez spojovaciu tabuľku game_platforms (rovnako ako žánre cez game_genres).
 *
 * @package App\Models
 */
class Platform extends Model
{
    public const MAX_NAME_LENGTH = 50;

    protected static ?string $tableName = 'platforms';
    protected static ?array $fillable = ['name'];
    protected ?int $id = null;
    protected string $name = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }
}
