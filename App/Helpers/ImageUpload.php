<?php

namespace App\Helpers;

use App\Configuration;
use Framework\Http\UploadedFile;

/**
 * Class ImageUpload
 *
 * Nahrávanie obrázkov do priečinka uploads – spoločný kód pre cover hry aj screenshoty.
 *
 * Typ obrázka sa zisťuje z obsahu súboru (finfo), nie z prípony ani z typu, ktorý posiela prehliadač –
 * oba sa dajú sfalšovať. Súbor sa ukladá pod novým náhodným názvom, takže používateľ nemôže prepísať
 * existujúci súbor ani podstrčiť vlastný názov.
 *
 * @package App\Helpers
 */
class ImageUpload
{
    /** Najväčšia veľkosť obrázka v bajtoch (2 MB – predvolený limit upload_max_filesize v PHP). */
    public const MAX_SIZE = 2 * 1024 * 1024;

    /** Povolené typy: MIME typ podľa obsahu súboru => prípona uloženého súboru. */
    public const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];


    /**
     * Zistí, či používateľ vo formulári vybral súbor (UPLOAD_ERR_NO_FILE = pole ostalo prázdne).
     *
     * @param UploadedFile|null $file Súbor z požiadavky ($request->file(...)).
     * @return bool True, ak bol súbor vybraný.
     */
    public static function isSelected(?UploadedFile $file): bool
    {
        return $file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE;
    }


    /**
     * Skontroluje vybraný obrázok: veľkosť, úspešné nahratie a povolený typ.
     *
     * UPLOAD_ERR_INI_SIZE znamená, že súbor prekročil limit PHP – vtedy ho PHP vôbec neprijme.
     *
     * @param UploadedFile $file Vybraný súbor.
     * @param string $label Názov poľa do chybovej hlášky, napr. "Cover image".
     * @return string|null Text chyby, alebo null, ak je obrázok v poriadku.
     */
    public static function error(UploadedFile $file, string $label): ?string
    {
        if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getSize() > self::MAX_SIZE) {
            return $label . ' must not be larger than ' . (self::MAX_SIZE / 1024 / 1024) . ' MB.';
        }
        if (!$file->isOk()) {
            return $label . ' could not be uploaded.';
        }
        if (self::extension($file) === null) {
            return $label . ' must be a JPG, PNG or WebP image.';
        }
        return null;
    }


    /**
     * Uloží skontrolovaný obrázok do uploads pod novým názvom "<prefix>-<16 náhodných hex znakov>.<prípona>".
     *
     * @param UploadedFile $file Obrázok, ktorý prešiel kontrolou error().
     * @param string $prefix Začiatok názvu súboru, napr. "cover" alebo "screenshot".
     * @return string|null Názov uloženého súboru (ukladá sa do databázy), alebo null, ak sa uložiť nepodarilo.
     */
    public static function store(UploadedFile $file, string $prefix): ?string
    {
        $fileName = $prefix . '-' . bin2hex(random_bytes(8)) . '.' . self::extension($file);
        return $file->store(Configuration::UPLOAD_DIR . $fileName) ? $fileName : null;
    }


    /**
     * Zmaže súbor z uploads – len súbory s daným prefixom, teda nahrané cez aplikáciu (ukážkové nikdy).
     * basename() odstráni z názvu prípadnú cestu (../), takže sa nedá zmazať nič mimo priečinka uploads.
     *
     * @param string|null $fileName Názov súboru z databázy; null = nie je čo mazať.
     * @param string $prefix Prefix súborov nahraných cez aplikáciu, napr. "cover".
     */
    public static function delete(?string $fileName, string $prefix): void
    {
        if ($fileName === null || !str_starts_with($fileName, $prefix . '-')) {
            return;
        }
        $path = Configuration::UPLOAD_DIR . basename($fileName);
        if (is_file($path)) {
            unlink($path);
        }
    }


    /**
     * Zistí typ obrázka z obsahu súboru a vráti k nemu príponu.
     *
     * @param UploadedFile $file Nahraný súbor.
     * @return string|null Prípona (jpg, png, webp), alebo null pri nepovolenom type.
     */
    private static function extension(UploadedFile $file): ?string
    {
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getFileTempPath());
        return self::TYPES[$mimeType] ?? null;
    }
}
