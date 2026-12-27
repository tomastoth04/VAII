<?php

namespace App\Controllers;

use App\Models\User;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class AdminController
 *
 * Administrácia používateľov – zoznam všetkých účtov a zmena ich rolí. Prístupné len pre rolu admin.
 *
 * @package App\Controllers
 */
class AdminController extends BaseController
{
    /**
     * Povolí všetky akcie tohto kontroléra len prihlásenému používateľovi s rolou admin.
     *
     * Kontrola platí pre všetky akcie (aj pre tie, ktoré pribudnú neskôr), takže nová akcia je automaticky
     * chránená. Neprihláseného framework presmeruje na prihlásenie, prihlásenému bez práv vráti 403.
     *
     * @param Request $request HTTP požiadavka.
     * @param string $action Názov požadovanej akcie.
     * @return bool True, ak je používateľ prihlásený a je admin.
     */
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn() && $this->user->isAdmin();
    }


    /**
     * Zobrazí zoznam všetkých používateľov (najnovší hore).
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML stránka so zoznamom používateľov.
     */
    public function index(Request $request): Response
    {
        return $this->html(['users' => User::getAll(null, [], 'created_at DESC, id DESC')]);
    }


    /**
     * Zmení rolu používateľa (POST: id, role).
     *
     * Ak klient pošle hlavičku "Accept: application/json" (AJAX), vráti JSON s novou rolou,
     * inak presmeruje späť na zoznam používateľov (funguje aj bez JavaScriptu).
     * Platnosť roly kontroluje User::setRole(), kontrolér ju znova neoveruje.
     *
     * @param Request $request HTTP požiadavka s parametrami id a role.
     * @return Response JSON {"role": "..."} alebo presmerovanie na zoznam používateľov.
     * @throws HttpException 405 – nie je to POST; 404 – používateľ neexistuje;
     *                       403 – admin mení vlastnú rolu; 400 – neplatná rola.
     */
    public function updateRole(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $userId = (int)$request->post('id');
        $newRole = (string)$request->post('role');

        $account = User::getOne($userId);
        if ($account === null) {
            throw new HttpException(404, 'User not found');
        } elseif ($account->getId() === $this->user->getId()) {
            throw new HttpException(403, 'Cannot change your own role');
        }
        try {
            $account->setRole($newRole);
        } catch (\InvalidArgumentException) {
            throw new HttpException(400, 'Invalid role');
        }
        $account->save();

        if ($request->wantsJson()) {
            return $this->json(['role' => $account->getRole()]);
        }
        return $this->redirect($this->url('admin.index'));
    }
}
