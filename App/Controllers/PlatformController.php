<?php

namespace App\Controllers;

use App\Models\Platform;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class PlatformController
 *
 * Správa platforiem (zoznam, pridanie, úprava, mazanie) – len pre kurátora a admina.
 * Funguje rovnako ako GenreController, platforma má len názov.
 *
 * @package App\Controllers
 */
class PlatformController extends BaseController
{
    /**
     * Povolí všetky akcie len prihlásenému správcovi katalógu (kurátor, admin).
     *
     * @param Request $request HTTP požiadavka.
     * @param string $action Názov požadovanej akcie.
     * @return bool True, ak má používateľ k akcii prístup.
     */
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn() && $this->user->canManageCatalog();
    }


    /**
     * Zobrazí zoznam platforiem na správu (abecedne) – pohľad Platform/manage.
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML stránka so zoznamom platforiem.
     */
    public function index(Request $request): Response
    {
        return $this->html([
            'platforms' => Platform::getAll(null, [], 'name ASC'),
        ], 'manage');
    }


    /**
     * Zobrazí prázdny formulár na pridanie novej platformy.
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML stránka s formulárom.
     */
    public function add(Request $request): Response
    {
        return $this->html($this->formData(new Platform()));
    }


    /**
     * Zobrazí formulár na úpravu existujúcej platformy.
     *
     * @param Request $request HTTP požiadavka s parametrom id.
     * @return Response HTML stránka s formulárom.
     * @throws HttpException 404 – platforma neexistuje.
     */
    public function edit(Request $request): Response
    {
        return $this->html($this->formData($this->findPlatform($request)));
    }


    /**
     * Uloží platformu z formulára (vytvorí novú, alebo upraví existujúcu podľa skrytého poľa id).
     *
     * Pri chybách znova zobrazí formulár s chybou pri názve a so zadanou hodnotou.
     *
     * @param Request $request HTTP požiadavka s údajmi z formulára.
     * @return Response Formulár s chybami, alebo presmerovanie na zoznam platforiem.
     * @throws HttpException 405 – nie je to POST; 404 – pri úprave platforma s daným id neexistuje.
     */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $platform = (int)$request->value('id') > 0
            ? $this->findPlatform($request)
            : new Platform();

        $platform->setFromRequest($request);
        $platform->setName(trim($platform->getName()));

        $errors = $this->platformErrors($platform);
        if (!empty($errors)) {
            return $this->html(
                $this->formData($platform, $errors),
                $platform->getId() === null ? 'add' : 'edit'
            );
        }

        $platform->save();

        return $this->redirect($this->url('platform.index'));
    }


    /**
     * Zmaže platformu (POST: id). Väzby na hry v game_platforms zmaže databáza (ON DELETE CASCADE).
     *
     * Pri AJAX požiadavke (Accept: application/json, public/js/delete.js) vráti JSON s počtom
     * zostávajúcich platforiem, inak presmeruje na zoznam platforiem.
     *
     * @param Request $request HTTP požiadavka s parametrom id.
     * @return Response JSON {"deleted": true, "count": N} alebo presmerovanie na zoznam platforiem.
     * @throws HttpException 405 – nie je to POST; 404 – platforma neexistuje.
     */
    public function delete(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $this->findPlatform($request)->delete();

        if ($request->wantsJson()) {
            return $this->json(['deleted' => true, 'count' => Platform::getCount()]);
        }
        return $this->redirect($this->url('platform.index'));
    }


    /**
     * Pripraví dáta pre formulár platformy (pohľady add aj edit).
     *
     * @param Platform $platform Nová alebo upravovaná platforma.
     * @param array<string, string> $errors Chyby z kontroly formulára (kľúč = názov poľa).
     * @return array<string, mixed> Dáta pre pohľady Platform/add a Platform/edit.
     */
    private function formData(Platform $platform, array $errors = []): array
    {
        return [
            'platform' => $platform,
            'errors' => $errors,
        ];
    }


    /**
     * Skontroluje názov platformy: povinný, max. dĺžka a jedinečnosť (bez upravovanej platformy, id <> ?).
     *
     * @param Platform $platform Platforma s hodnotami z formulára.
     * @return array<string, string> Chyby, kde kľúč je názov poľa; prázdne pole = bez chýb.
     */
    private function platformErrors(Platform $platform): array
    {
        $errors = [];
        $name = $platform->getName();

        if ($name === '') {
            $errors['name'] = 'Platform name is required.';
        } elseif (mb_strlen($name) > Platform::MAX_NAME_LENGTH) {
            $errors['name'] = 'Platform name must not exceed ' . Platform::MAX_NAME_LENGTH . ' characters.';
        } elseif (!empty(Platform::getAll('name = ? AND id <> ?', [$name, $platform->getId() ?? 0]))) {
            $errors['name'] = 'A platform with this name already exists.';
        }

        return $errors;
    }


    /**
     * Nájde platformu podľa parametra id (z POST alebo z URL).
     *
     * @param Request $request HTTP požiadavka s parametrom id.
     * @return Platform Nájdená platforma.
     * @throws HttpException 404 – platforma neexistuje.
     */
    private function findPlatform(Request $request): Platform
    {
        $platform = Platform::getOne((int)$request->value('id'));
        if ($platform === null) {
            throw new HttpException(404, 'Platform not found');
        }
        return $platform;
    }
}
