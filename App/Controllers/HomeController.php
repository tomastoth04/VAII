<?php

namespace App\Controllers;

use App\Models\Game;
use App\Models\Review;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class HomeController
 *
 * Domovská stránka – naposledy pridané a najlepšie hodnotené hry. Je verejná a je to aj predvolený controller
 * (adresa bez parametra c).
 *
 * @package App\Controllers
 */
class HomeController extends BaseController
{
    /**
     * Domovská stránka je verejná – povolí všetky akcie.
     *
     * @param Request $request HTTP požiadavka.
     * @param string $action Názov požadovanej akcie.
     * @return bool Vždy true.
     */
    public function authorize(Request $request, string $action): bool
    {
        return true;
    }


    /**
     * Zobrazí domovskú stránku: 4 naposledy pridané hry (Fresh into the Vault) a 4 najlepšie hodnotené
     * (Best in the Vault).
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML domovskej stránky.
     */
    public function index(Request $request): Response
    {
        $recentGames = Game::getAll(null, [], 'added_at DESC', 4);
        $ratings = Review::getRatingSummaries();
        return $this->html([
            'recentGames' => $recentGames,
            'topGames' => Game::getTopRated(4),
            'ratings' => $ratings,
        ]);
    }
}
