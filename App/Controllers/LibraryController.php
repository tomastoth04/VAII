<?php

namespace App\Controllers;

use App\Models\Game;
use App\Models\Review;
use App\Models\UserGame;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class LibraryController
 *
 * Stránka My Library prihláseného používateľa – záložky Library (stavy backlog, playing, completed,
 * abandoned) a Wishlist – a pridávanie, zmena stavu a odstraňovanie hier z jeho zoznamu.
 *
 * Všetky akcie pracujú len so záznamami prihláseného používateľa: user_id sa berie z prihlásenia
 * a záznam sa hľadá podľa dvojice používateľ + hra, nikdy podľa ID z formulára (ochrana pred IDOR).
 *
 * @package App\Controllers
 */
class LibraryController extends BaseController
{
    /**
     * Všetky akcie sú len pre prihláseného používateľa; neprihláseného framework presmeruje na prihlásenie.
     *
     * @param Request $request HTTP požiadavka.
     * @param string $action Názov požadovanej akcie.
     * @return bool True, ak je používateľ prihlásený.
     */
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn();
    }


    /**
     * Záložka Library – hry používateľa okrem wishlistu (pohľad Library/index).
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML stránka knižnice.
     */
    public function index(Request $request): Response
    {
        return $this->html($this->pageData('library', UserGame::findLibrary($this->user->getId())), 'index');
    }


    /**
     * Záložka Wishlist – hry so stavom wishlist (ten istý pohľad Library/index).
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML stránka wishlistu.
     */
    public function wishlist(Request $request): Response
    {
        return $this->html($this->pageData('wishlist', UserGame::findWishlist($this->user->getId())), 'index');
    }


    /**
     * Pridá hru do zoznamu prihláseného používateľa alebo zmení jej stav a čas hrania
     * (POST: game_id, status, hours_played, return).
     *
     * Hodnoty kontroluje server: neexistujúca hra → 404, neplatný stav alebo čas → 400. Formulár má rovnaké
     * obmedzenia v HTML (select, number s min/max/step), takže na 400 narazí len podvrhnutá požiadavka.
     * Pri stave wishlist sa čas hrania neukladá.
     *
     * @param Request $request HTTP požiadavka s údajmi z formulára.
     * @return Response Presmerovanie späť (detail hry, Library alebo Wishlist podľa poľa return).
     * @throws HttpException 405 – nie je to POST; 404 – hra neexistuje; 400 – neplatný stav alebo čas hrania.
     */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $game = $this->findGame($request);

        $status = (string)$request->post('status');
        if (!array_key_exists($status, UserGame::STATUSES)) {
            throw new HttpException(400, 'Invalid status.');
        }

        // Prázdne pole = čas nezadaný (null). filter_var kontroluje pôvodný reťazec – "1.5" ani "-3" neprejdú.
        $hoursInput = trim((string)$request->post('hours_played'));
        $hoursPlayed = null;
        if ($hoursInput !== '' && $status !== UserGame::WISHLIST) {
            $hoursPlayed = filter_var($hoursInput, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => UserGame::MAX_HOURS_PLAYED],
            ]);
            if ($hoursPlayed === false) {
                throw new HttpException(400, 'Invalid hours played.');
            }
        }

        $userGame = UserGame::findByUserAndGame($this->user->getId(), $game->getId());
        if ($userGame === null) {
            $userGame = new UserGame();
            $userGame->setUserId($this->user->getId());
            $userGame->setGameId($game->getId());
            $userGame->setAddedAt(date('Y-m-d'));
        }
        $userGame->setStatus($status);
        $userGame->setHoursPlayed($hoursPlayed);
        $userGame->save();

        return $this->redirectBack($request, $game->getId());
    }


    /**
     * Odstráni hru zo zoznamu prihláseného používateľa (POST: game_id, return).
     *
     * Ak hru v zozname nemá (napr. dvojklik alebo druhá otvorená karta prehliadača), nie je čo mazať
     * a výsledok je rovnaký – preto to nie je chyba.
     *
     * @param Request $request HTTP požiadavka s údajmi z formulára.
     * @return Response Presmerovanie späť (detail hry, Library alebo Wishlist podľa poľa return).
     * @throws HttpException 405 – nie je to POST; 404 – hra neexistuje.
     */
    public function remove(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $game = $this->findGame($request);

        UserGame::findByUserAndGame($this->user->getId(), $game->getId())?->delete();

        return $this->redirectBack($request, $game->getId());
    }


    /**
     * Pripraví dáta pre pohľad Library/index (obe záložky).
     *
     * @param string $tab Aktívna záložka: "library" alebo "wishlist".
     * @param UserGame[] $entries Záznamy, ktoré sa majú zobraziť.
     * @return array<string, mixed> Dáta pre pohľad vrátane počtov na záložky a hodnotení pre karty hier.
     */
    private function pageData(string $tab, array $entries): array
    {
        return [
            'tab' => $tab,
            'entries' => $entries,
            'libraryCount' => UserGame::getCount(
                'user_id = ? AND status != ?',
                [$this->user->getId(), UserGame::WISHLIST]
            ),
            'wishlistCount' => UserGame::getCount(
                'user_id = ? AND status = ?',
                [$this->user->getId(), UserGame::WISHLIST]
            ),
            'ratings' => Review::getRatingSummaries(),   // karta hry (_card.view.php) zobrazuje hodnotenie
        ];
    }


    /**
     * Nájde hru podľa POST parametra game_id.
     *
     * @param Request $request HTTP požiadavka s parametrom game_id.
     * @return Game Nájdená hra.
     * @throws HttpException 404 – hra neexistuje.
     */
    private function findGame(Request $request): Game
    {
        $game = Game::getOne((int)$request->post('game_id'));
        if ($game === null) {
            throw new HttpException(404, 'Game not found');
        }
        return $game;
    }


    /**
     * Presmeruje späť na stránku, z ktorej prišiel formulár (skryté pole return).
     *
     * Formulár posiela len jednu z pevných hodnôt, nie celú URL – presmerovanie na adresu z požiadavky
     * by útočník mohol zneužiť na presmerovanie na cudziu stránku (open redirect).
     *
     * @param Request $request HTTP požiadavka s poľom return ("library", "wishlist", inak detail hry).
     * @param int $gameId ID hry pre návrat na jej detail.
     * @return Response Presmerovanie.
     */
    private function redirectBack(Request $request, int $gameId): Response
    {
        $url = match ($request->post('return')) {
            'library' => $this->url('library.index'),
            'wishlist' => $this->url('library.wishlist'),
            default => $this->url('game.detail', ['id' => $gameId]) . '#my-library',
        };
        return $this->redirect($url);
    }
}
