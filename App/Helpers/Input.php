<?php

namespace App\Helpers;

/**
 * Pomocné funkcie na úpravu hodnôt z formulárov pred kontrolou a uložením.
 *
 * Statické metódy, ktoré používa viac kontrolérov (hry, žánre…), aby sa rovnaký kód neopakoval.
 */
class Input
{
    /**
     * Oreže hodnotu o medzery na okrajoch; prázdny reťazec (alebo null) vráti ako null.
     *
     * Používa sa pri nepovinných poliach, aby sa do databázy namiesto '' alebo '   ' uložilo NULL
     * (skutočne nevyplnená hodnota).
     *
     * @param string|null $value Hodnota z formulára.
     * @return string|null Orezaná hodnota, alebo null, ak je prázdna.
     */
    public static function emptyToNull(?string $value): ?string
    {
        $value = trim((string)$value);
        return $value === '' ? null : $value;
    }
}
