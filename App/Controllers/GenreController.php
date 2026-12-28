<?php

namespace App\Controllers;

use App\Helpers\Input;
use App\Models\Genre;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class GenreController
 *
 * Správa žánrov (zoznam, pridanie, úprava, mazanie) – len pre kurátora a admina.
 *
 * @package App\Controllers
 */
class GenreController extends BaseController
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
     * Zobrazí zoznam žánrov na správu (najnovšie pridané hore) – pohľad Genre/manage.
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML stránka so zoznamom žánrov.
     */
    public function index(Request $request): Response
    {
        return $this->html([
            'genres' => Genre::getAll(null, [], 'added_at DESC, id DESC'),
        ], 'manage');
    }


    /**
     * Zobrazí prázdny formulár na pridanie nového žánru.
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML stránka s formulárom.
     */
    public function add(Request $request): Response
    {
        return $this->html($this->formData(new Genre()));
    }


    /**
     * Zobrazí formulár na úpravu existujúceho žánru.
     *
     * @param Request $request HTTP požiadavka s parametrom id.
     * @return Response HTML stránka s formulárom.
     * @throws HttpException 404 – žáner neexistuje.
     */
    public function edit(Request $request): Response
    {
        return $this->html($this->formData($this->findGenre($request)));
    }


    /**
     * Uloží žáner z formulára (vytvorí nový, alebo upraví existujúci podľa skrytého poľa id).
     *
     * Hodnoty najprv upraví (orezanie medzier, prázdny popis na null) a skontroluje na serveri.
     * Pri chybách znova zobrazí formulár s chybami pri poliach a so zadanými hodnotami.
     *
     * @param Request $request HTTP požiadavka s údajmi z formulára.
     * @return Response Formulár s chybami, alebo presmerovanie na zoznam žánrov.
     * @throws HttpException 405 – nie je to POST; 404 – pri úprave žáner s daným id neexistuje.
     */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $genre = (int)$request->value('id') > 0
            ? $this->findGenre($request)
            : new Genre();

        $genre->setFromRequest($request);

        $genre->setName(trim($genre->getName()));
        $genre->setDescription(Input::emptyToNull($genre->getDescription()));
        if ($genre->getAddedAt() === '') {
            $genre->setAddedAt(date('Y-m-d'));
        }

        $errors = $this->genreErrors($genre);
        if (!empty($errors)) {
            return $this->html(
                $this->formData($genre, $errors),
                $genre->getId() === null ? 'add' : 'edit'
            );
        }

        $genre->save();

        return $this->redirect($this->url('genre.index'));
    }


    /**
     * Zmaže žáner (POST: id). Väzby na hry v game_genres zmaže databáza automaticky (ON DELETE CASCADE).
     *
     * Ak klient pošle hlavičku "Accept: application/json" (AJAX z public/js/delete.js), vráti JSON
     * s počtom zostávajúcich žánrov, inak presmeruje na zoznam žánrov (funguje aj bez JavaScriptu).
     *
     * @param Request $request HTTP požiadavka s parametrom id.
     * @return Response JSON {"deleted": true, "count": N} alebo presmerovanie na zoznam žánrov.
     * @throws HttpException 405 – nie je to POST; 404 – žáner neexistuje.
     */
    public function delete(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $this->findGenre($request)->delete();

        if ($request->wantsJson()) {
            return $this->json(['deleted' => true, 'count' => Genre::getCount()]);
        }
        return $this->redirect($this->url('genre.index'));
    }


    /**
     * Pripraví dáta pre formulár žánru (pohľady add aj edit) – používajú ju add(), edit() a save() pri chybe.
     *
     * @param Genre $genre Nový alebo upravovaný žáner.
     * @param array<string, string> $errors Chyby z kontroly formulára (kľúč = názov poľa).
     * @return array<string, mixed> Dáta pre pohľady Genre/add a Genre/edit.
     */
    private function formData(Genre $genre, array $errors = []): array
    {
        return [
            'genre' => $genre,
            'errors' => $errors,
        ];
    }


    /**
     * Skontroluje údaje žánru na serveri (hodnoty sú už upravené v objekte $genre).
     *
     * Pri názve najprv overí, či je platný (povinný, dĺžka), a až potom, či je voľný – dotaz do databázy
     * sa vďaka elseif spustí len pre platný názov. Pri jedinečnosti sa vynechá upravovaný žáner (id <> ?),
     * inak by úprava len popisu hlásila obsadený názov. Kolácia stĺpca je case-insensitive, takže
     * "action" a "Action" sa považujú za rovnaký názov.
     *
     * @param Genre $genre Žáner s hodnotami z formulára.
     * @return array<string, string> Chyby, kde kľúč je názov poľa; prázdne pole = bez chýb.
     */
    private function genreErrors(Genre $genre): array
    {
        $errors = [];

        if ($genre->getName() === '') {
            $errors['name'] = 'Genre name is required.';
        } elseif (mb_strlen($genre->getName()) > Genre::MAX_NAME_LENGTH) {
            $errors['name'] = 'Genre name must not exceed ' . Genre::MAX_NAME_LENGTH . ' characters.';
        } elseif (!empty(Genre::getAll('name = ? AND id <> ?', [$genre->getName(), $genre->getId() ?? 0]))) {
            $errors['name'] = 'A genre with this name already exists.';
        }

        $description = $genre->getDescription();
        if ($description !== null && mb_strlen($description) > Genre::MAX_DESCRIPTION_LENGTH) {
            $errors['description'] = 'Description must not exceed ' . Genre::MAX_DESCRIPTION_LENGTH . ' characters.';
        }

        return $errors;
    }


    /**
     * Nájde žáner podľa parametra id (z POST alebo z URL).
     *
     * @param Request $request HTTP požiadavka s parametrom id.
     * @return Genre Nájdený žáner.
     * @throws HttpException 404 – žáner neexistuje.
     */
    private function findGenre(Request $request): Genre
    {
        $genre = Genre::getOne((int)$request->value('id'));
        if ($genre === null) {
            throw new HttpException(404, 'Genre not found');
        }
        return $genre;
    }
}
