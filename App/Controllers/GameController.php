<?php

namespace App\Controllers;

use App\Models\Game;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use App\Models\Genre;
use App\Models\Review;

/**
 * Class GameController
 *
 * Hry v katalógu: verejný katalóg a detail hry, správa hier (pridanie, úprava, mazanie) pre kurátora a admina
 * a ukladanie recenzií prihlásených používateľov.
 *
 * @package App\Controllers
 */
class GameController extends BaseController
{
    /**
     * Zobrazí katalóg hier. Vyhľadávanie, filtrovanie podľa žánrov a triedenie robí JavaScript priamo
     * v prehliadači (public/js/script.js), preto sa posielajú všetky hry a všetky žánre do filtra.
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML stránka katalógu.
     */
    public function index(Request $request): Response
    {
        $ratings = Review::getRatingSummaries();
        return $this->html([
            'games' => Game::getAll(),
            'genres' => Genre::getAll(),
            'ratings' => $ratings
        ]);
    }


    /**
     * Zobrazí prázdny formulár na pridanie novej hry.
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML stránka s formulárom.
     */
    public function add(Request $request): Response
    {
        return $this->html([
            'game' => new Game(),
            'genres' => Genre::getAll(),
            'selectedGenreIds' => []
        ]);
    }


    /**
     * Zobrazí formulár na úpravu existujúcej hry so zaškrtnutými žánrami hry.
     *
     * @param Request $request HTTP požiadavka s parametrom id.
     * @return Response HTML stránka s formulárom.
     * @throws HttpException 404 – hra neexistuje.
     */
    public function edit(Request $request): Response
    {
        $game = $this->findGame($request);

        return $this->html([
            'game' => $game,
            'genres' => Genre::getAll(),
            'selectedGenreIds' => $game->getGenreIds()
        ]);
    }


    /**
     * Save a game (either create a new one or update an existing one).
     * Dôležité je poradie operácií.
     * Najprv ukladáme hru, pretože až po jej uložení máme jej ID potrebné na vytvorenie záznamov v game_genres.
     *
     * @param Request $request The HTTP request object containing form data.
     * @return Response A redirect response to the game management page.
     * @throws HttpException 404 – pri úprave hra s daným id neexistuje.
     */
    public function save(Request $request): Response
    {
        $game = (int)$request->value('id') > 0
            ? $this->findGame($request)
            : new Game();

        $game->setFromRequest($request);

        if ($game->getReleaseDate() === '') {
            $game->setReleaseDate(null);
        }

        if ($game->getAddedAt() === '') {
            $game->setAddedAt(date('Y-m-d'));
        }

        // Uloženie hry
        $game->save();

        // Získanie vybraných žánrov z formulára
        $postData = $request->post();
        $genreIds = $postData['genres'] ?? [];

        if (!is_array($genreIds)) {
            $genreIds = [];
        }

        // Aktualizácia prepojení hry so žánrami
        $game->syncGenres($genreIds);

        return $this->redirect($this->url('game.manage'));
    }


    /**
     * Nájde hru podľa parametra id (z POST alebo z URL).
     *
     * @param Request $request HTTP požiadavka s parametrom id.
     * @return Game Nájdená hra.
     * @throws HttpException 404 – hra neexistuje.
     */
    private function findGame(Request $request): Game
    {
        $game = Game::getOne((int)$request->value('id'));
        if ($game === null) {
            throw new HttpException(404, 'Game not found');
        }
        return $game;
    }


    /**
     * Zobrazí zoznam hier na správu (najnovšie pridané hore) s tlačidlami Edit a Delete.
     *
     * @param Request $request HTTP požiadavka.
     * @return Response HTML stránka so zoznamom hier.
     */
    public function manage(Request $request): Response
    {
        return $this->html(['games' => Game::getAll(null, [], 'added_at DESC')]);
    }


    /**
     * Zmaže hru (POST: id). Recenzie a väzby na žánre sa zmažú v databáze automaticky (ON DELETE CASCADE).
     *
     * Ak klient pošle hlavičku "Accept: application/json" (AJAX z public/js/delete.js), vráti JSON
     * s počtom zostávajúcich hier, inak presmeruje na správu hier (funguje aj bez JavaScriptu).
     *
     * @param Request $request HTTP požiadavka s parametrom id.
     * @return Response JSON {"deleted": true, "count": N} alebo presmerovanie na správu hier.
     * @throws HttpException 405 – nie je to POST; 404 – hra neexistuje.
     */
    public function delete(Request $request): Response
    {
        // Ensure that the request is a POST request for deletion, because deletion should not be allowed
        // via GET requests for security reasons.
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $this->findGame($request)->delete();

        if ($request->wantsJson()) {
            return $this->json(['deleted' => true, 'count' => Game::getCount()]);
        }
        return $this->redirect($this->url('game.manage'));
    }


    /**
     * Určí, kto smie spustiť akciu tohto kontroléra.
     *
     * Verejné sú len katalóg a detail hry; recenzie smie ukladať každý prihlásený používateľ; všetky ostatné
     * akcie (aj neskôr pridané) sú len pre správcov katalógu (deny by default).
     *
     * @param Request $request HTTP požiadavka.
     * @param string $action Názov požadovanej akcie.
     * @return bool True, ak má používateľ k akcii prístup.
     */
    public function authorize(Request $request, string $action): bool
    {
        // verejné – katalóg a detail hry
        if (in_array($action, ['index', 'detail'], true)) {
            return true;
        }

        // recenzie – stačí byť prihlásený (kontrola vlastníka je priamo v akciách)
        if (in_array($action, ['saveReview', 'deleteReview'], true)) {
            return $this->user->isLoggedIn();
        }

        // všetko ostatné – správa katalógu
        return $this->user->isLoggedIn() && $this->user->canManageCatalog();
    }


    /**
     * Zobrazí detail hry s recenziami, priemerným hodnotením a formulárom na vlastnú recenziu.
     *
     * @param Request $request HTTP požiadavka s parametrom id.
     * @return Response HTML stránka detailu hry.
     * @throws HttpException 404 – hra neexistuje.
     */
    public function detail(Request $request): Response
    {
        return $this->html($this->detailData($this->findGame($request)));
    }


    /**
     * Pripraví dáta pre pohľad detailu hry. Používa ju detail() aj saveReview() (pri chybe vo formulári),
     * aby sa príprava dát neopakovala.
     *
     * Priemerné hodnotenie sa počíta z už načítaných recenzií, bez ďalšieho SQL dotazu.
     *
     * @param Game $game Hra, ktorej detail sa zobrazuje.
     * @param array<string, string> $reviewErrors Chyby z formulára recenzie (kľúč = názov poľa).
     * @param array{rating: int|string, content: string}|null $reviewForm Hodnoty formulára po chybe; null =
     *        vyplniť vlastnou recenziou prihláseného používateľa (ak existuje), inak prázdny formulár.
     * @return array<string, mixed> Dáta pre pohľad Game/detail.
     */
    private function detailData(Game $game, array $reviewErrors = [], ?array $reviewForm = null): array
    {
        $reviews = Review::findForGame($game->getId());
        $averageRating = count($reviews) > 0
            ? array_sum(array_map(fn(Review $review) => $review->getRating(), $reviews)) / count($reviews)
            : null;
        $myReview = $this->user->isLoggedIn()
            ? Review::findByGameAndUser($game->getId(), $this->user->getId())
            : null;

        // Po chybe vo formulári ostanú zadané hodnoty, inak sa formulár vyplní vlastnou recenziou (ak existuje).
        $reviewForm ??= [
            'rating' => $myReview?->getRating() ?? '',
            'content' => $myReview?->getContent() ?? '',
        ];

        return [
            'game' => $game,
            'genres' => $game->getGenres(),
            'reviews' => $reviews,
            'myReview' => $myReview,
            'averageRating' => $averageRating,
            'reviewErrors' => $reviewErrors,
            'reviewForm' => $reviewForm,
        ];
    }


    /**
     * Uloží recenziu prihláseného používateľa k hre (POST: id hry, rating, content).
     *
     * Ak používateľ k hre recenziu ešte nemá, vytvorí novú, inak upraví existujúcu – podľa prihláseného
     * používateľa, nie podľa údajov z formulára. Vstupy kontroluje na serveri (hodnotenie celé číslo v rozsahu,
     * dĺžka textu); pri chybe znova zobrazí detail s chybami a zadanými hodnotami. Po úspechu presmeruje
     * na detail hry (Post/Redirect/Get – F5 formulár neodošle znova).
     *
     * @param Request $request HTTP požiadavka s parametrami id, rating a content.
     * @return Response Detail hry s chybami, alebo presmerovanie na detail hry.
     * @throws HttpException 405 – nie je to POST; 404 – hra neexistuje.
     */
    public function saveReview(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $game = $this->findGame($request);

        // filter_var kontroluje pôvodný reťazec z formulára – "7.9" alebo "5abc" neprejdú
        $ratingInput = (string)$request->post('rating');
        $rating = filter_var($ratingInput, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => Review::MIN_RATING, 'max_range' => Review::MAX_RATING],
        ]);
        $content = trim((string)$request->post('content'));

        $errors = [];
        if ($rating === false) {
            $errors['rating'] = 'Rating must be a whole number between '
                . Review::MIN_RATING . ' and ' . Review::MAX_RATING . '.';
        }
        if (mb_strlen($content) > Review::MAX_CONTENT_LENGTH) {
            $errors['content'] = 'Review must not exceed ' . Review::MAX_CONTENT_LENGTH . ' characters.';
        }
        if (!empty($errors)) {
            return $this->html(
                $this->detailData($game, $errors, ['rating' => $ratingInput, 'content' => $content]),
                'detail'
            );
        }

        // Pracujeme vždy s recenziou prihláseného používateľa – ID recenzie z formulára
        // neprijímame (ochrana pred IDOR).
        $review = Review::findByGameAndUser($game->getId(), $this->user->getId());
        if ($review === null) {
            $review = new Review();
            $review->setGameId($game->getId());
            $review->setUserId($this->user->getId());
            $review->setCreatedAt(date('Y-m-d'));
        }
        $review->setRating($rating);
        $review->setContent($content === '' ? null : $content);
        $review->save();

        return $this->redirect($this->url('game.detail', ['id' => $game->getId()]) . '#reviews');
    }


    /**
     * Zmaže recenziu (POST: review_id). Zmazať ju smie jej autor, alebo moderátor (kurátor, admin).
     *
     * Ochrana pred IDOR: authorize() overí len prihlásenie, preto sa tu po nájdení recenzie overuje aj to,
     * či ju prihlásený používateľ smie zmazať – inak by stačilo v prehliadači prepísať review_id na cudziu.
     *
     * @param Request $request HTTP požiadavka s parametrom review_id.
     * @return Response Presmerovanie na detail hry, ku ktorej recenzia patrila.
     * @throws HttpException 405 – nie je to POST; 404 – recenzia neexistuje; 403 – nie je autor ani moderátor.
     */
    public function deleteReview(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $review = Review::getOne((int)$request->post('review_id'));

        if ($review === null) {
            throw new HttpException(404, 'Review not found');
        }

        if (!$review->canBeDeletedBy($this->user->getIdentity())) {
            throw new HttpException(403, 'You can only delete your own reviews.');
        }

        $gameId = $review->getGameId();
        $review->delete();

        return $this->redirect($this->url('game.detail', ['id' => $gameId]) . '#reviews');
    }
}
