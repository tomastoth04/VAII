<?php

namespace App\Controllers;

use App\Helpers\Input;
use App\Models\Game;
use App\Models\UserGame;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use App\Models\Genre;
use App\Models\Platform;
use App\Models\Review;
use App\Configuration;
use Framework\Http\UploadedFile;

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
            'platforms' => Platform::getAll(null, [], 'name ASC'),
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
        return $this->html($this->formData(new Game(), [], []));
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
        return $this->html($this->formData($game, $game->getGenreIds(), $game->getPlatformIds()));
    }

    /**
     * Uloží hru z formulára (vytvorí novú, alebo upraví existujúcu podľa skrytého poľa id).
     *
     * Hodnoty najprv upraví (orezanie medzier, prázdne nepovinné polia na null) a skontroluje na serveri.
     * Pri chybách znova zobrazí formulár s chybami pri poliach a so zadanými hodnotami. Dôležité je poradie
     * ukladania: najprv hra, pretože až po jej uložení má ID potrebné na záznamy v game_genres
     * a game_platforms.
     *
     * @param Request $request HTTP požiadavka s údajmi z formulára.
     * @return Response Formulár s chybami, alebo presmerovanie na správu hier.
     * @throws HttpException 405 – nie je to POST; 404 – pri úprave hra s daným id neexistuje.
     */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $game = (int)$request->value('id') > 0
            ? $this->findGame($request)
            : new Game();

        $game->setFromRequest($request);

        // Úprava hodnôt pred kontrolou: orezanie medzier, prázdne nepovinné polia sa uložia ako NULL
        $game->setTitle(trim($game->getTitle()));
        $game->setDescription(Input::emptyToNull($game->getDescription()));
        $game->setReleaseDate(Input::emptyToNull($game->getReleaseDate()));
        $game->setDeveloper(Input::emptyToNull($game->getDeveloper()));
        $game->setPublisher(Input::emptyToNull($game->getPublisher()));
        if ($game->getAddedAt() === '') {
            $game->setAddedAt(date('Y-m-d'));
        }

        // ID vybraných žánrov z checkboxov (reťazce) prevedieme na čísla
        $genreIds = $request->post('genres') ?? [];
        $genreIds = is_array($genreIds) ? array_map('intval', $genreIds) : [];

        $cover = $request->file('cover');

        $platformIds = $request->post('platforms') ?? [];
        $platformIds = is_array($platformIds) ? array_map('intval', $platformIds) : [];

        $errors = $this->gameErrors($game, $genreIds, $platformIds, $cover);
        if (!empty($errors)) {
            return $this->html(
                $this->formData($game, $genreIds, $platformIds, $errors),
                $game->getId() === null ? 'add' : 'edit'
            );
        }

        $oldCover = null;
        if ($cover !== null && $cover->getError() !== UPLOAD_ERR_NO_FILE) {
            $fileName = 'cover-' . bin2hex(random_bytes(8)) . '.' . $this->coverExtension($cover);
            if (!$cover->store(Configuration::UPLOAD_DIR . $fileName)) {
                throw new HttpException(500, 'Cover image could not be saved on the server.');
            }
            $oldCover = $game->getCoverImage();
            $game->setCoverImage($fileName);
        }

        $game->save();
        $game->syncGenres($genreIds);
        $game->syncPlatforms($platformIds);

        if ($oldCover !== null && $oldCover !== $game->getCoverImage()) {
            $this->deleteCover($oldCover);
        }

        return $this->redirect($this->url('game.manage'));
    }

    /**
     * Pripraví dáta pre formulár hry (pohľady add aj edit) – používajú ju add(), edit() a save() pri chybe.
     *
     * @param Game $game Nová alebo upravovaná hra.
     * @param int[] $selectedGenreIds ID žánrov, ktoré majú byť zaškrtnuté.
     * @param int[] $selectedPlatformIds ID platforiem, ktoré majú byť zaškrtnuté.
     * @param array<string, string> $errors Chyby z kontroly formulára (kľúč = názov poľa).
     * @return array<string, mixed> Dáta pre pohľady Game/add a Game/edit.
     */
    private function formData(
        Game $game,
        array $selectedGenreIds,
        array $selectedPlatformIds,
        array $errors = []
    ): array {
        return [
            'game' => $game,
            'genres' => Genre::getAll(),
            'selectedGenreIds' => $selectedGenreIds,
            'platforms' => Platform::getAll(null, [], 'name ASC'),
            'selectedPlatformIds' => $selectedPlatformIds,
            'ratings' => Review::getRatingSummaries(),   // náhľad karty pri úprave
            'errors' => $errors,
        ];
    }

    /**
     * Skontroluje údaje hry na serveri (hodnoty sú už upravené v objekte $game).
     *
     * Pre každé pole vráti najviac jednu chybu. Kontrola žánrov a platforiem zachytí podstrčené ID, ktoré
     * v databáze neexistuje a inak by skončilo chybou cudzieho kľúča v databáze (chyba 500).
     *
     * @param Game $game Hra s hodnotami z formulára.
     * @param int[] $genreIds ID vybraných žánrov.
     * @param int[] $platformIds ID vybraných platforiem.
     * @param UploadedFile|null $cover Nahraný cover (aj keď používateľ súbor nevybral – vtedy UPLOAD_ERR_NO_FILE).
     * @return array<string, string> Chyby, kde kľúč je názov poľa; prázdne pole = bez chýb.
     */
    private function gameErrors(Game $game, array $genreIds, array $platformIds, ?UploadedFile $cover): array
    {
        $errors = [];

        if ($game->getTitle() === '') {
            $errors['title'] = 'Game title is required.';
        } elseif (mb_strlen($game->getTitle()) > Game::MAX_TEXT_LENGTH) {
            $errors['title'] = 'Game title must not exceed ' . Game::MAX_TEXT_LENGTH . ' characters.';
        }

        $description = $game->getDescription();
        if ($description !== null && mb_strlen($description) > Game::MAX_DESCRIPTION_LENGTH) {
            $errors['description'] = 'Description must not exceed ' . Game::MAX_DESCRIPTION_LENGTH . ' characters.';
        }

        // createFromFormat je benevolentný (2025-02-31 spraví 3. marec), preto dátum naformátujeme späť
        // a porovnáme s pôvodným reťazcom – platný je len vtedy, keď sa zhodujú.
        $releaseDate = $game->getReleaseDate();
        if ($releaseDate !== null) {
            $date = \DateTime::createFromFormat('Y-m-d', $releaseDate);
            if ($date === false || $date->format('Y-m-d') !== $releaseDate) {
                $errors['release_date'] = 'Release date must be a valid date.';
            }
        }

        foreach (['developer' => $game->getDeveloper(), 'publisher' => $game->getPublisher()] as $field => $value) {
            if ($value !== null && mb_strlen($value) > Game::MAX_TEXT_LENGTH) {
                $errors[$field] = ucfirst($field) . ' must not exceed ' . Game::MAX_TEXT_LENGTH . ' characters.';
            }
        }

        $validIds = array_map(fn(Genre $genre) => $genre->getId(), Genre::getAll());
        if (!empty(array_diff($genreIds, $validIds))) {
            $errors['genres'] = 'Some of the selected genres do not exist.';
        }

        $validPlatformIds = array_map(fn(Platform $platform) => $platform->getId(), Platform::getAll());
        if (!empty(array_diff($platformIds, $validPlatformIds))) {
            $errors['platforms'] = 'Some of the selected platforms do not exist.';
        }

        // UPLOAD_ERR_NO_FILE = súbor nebol vybraný – cover je nepovinný (pri úprave ostane pôvodný)
        if ($cover !== null && $cover->getError() !== UPLOAD_ERR_NO_FILE) {
            if ($cover->getError() === UPLOAD_ERR_INI_SIZE || $cover->getSize() > Game::MAX_COVER_SIZE) {
                $errors['cover'] = 'Cover image must not be larger than 2 MB.';
            } elseif (!$cover->isOk()) {
                $errors['cover'] = 'Cover image could not be uploaded.';
            } elseif ($this->coverExtension($cover) === null) {
                $errors['cover'] = 'Cover image must be a JPG, PNG or WebP image.';
            }
        }

        return $errors;
    }


    /**
     * Zmaže súbor coveru z disku – len covery nahrané cez aplikáciu (cover-…), ukážkové covery nikdy.
     * basename() odstráni z názvu prípadnú cestu (../), takže sa nedá zmazať nič mimo priečinka uploads.
     */
    private function deleteCover(?string $fileName): void
    {
        if ($fileName === null || !str_starts_with($fileName, 'cover-')) {
            return;
        }
        $path = Configuration::UPLOAD_DIR . basename($fileName);
        if (is_file($path)) {
            unlink($path);
        }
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

        $game = $this->findGame($request);
        $fileName = $game->getCoverImage();
        $game->delete();
        $this->deleteCover($fileName);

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

        $libraryEntry = $this->user->isLoggedIn()
            ? UserGame::findByUserAndGame($this->user->getId(), $game->getId())
            : null;

        return [
            'game' => $game,
            'genres' => $game->getGenres(),
            'platforms' => $game->getPlatforms(),
            'reviews' => $reviews,
            'myReview' => $myReview,
            'averageRating' => $averageRating,
            'reviewErrors' => $reviewErrors,
            'reviewForm' => $reviewForm,
            'libraryEntry' => $libraryEntry,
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


    /**
     * Zistí typ obrázka z obsahu nahraného súboru a vráti k nemu príponu, alebo null pri nepovolenom type.
     * Typ, ktorý posiela prehliadač ($cover->getType()), sa dá sfalšovať, preto ho nepoužívame.
     */
    private function coverExtension(UploadedFile $cover): ?string
    {
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($cover->getFileTempPath());
        return Game::COVER_TYPES[$mimeType] ?? null;
    }
}
