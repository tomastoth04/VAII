<?php

namespace App\Controllers;

use App\Helpers\ImageUpload;
use App\Helpers\Input;
use App\Models\Game;
use App\Models\GameImage;
use App\Models\UserGame;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use App\Models\Genre;
use App\Models\Platform;
use App\Models\Review;
use Framework\Http\UploadedFile;

/**
 * Class GameController
 *
 * Hry v katalógu: verejný katalóg a detail hry, správa hier (pridanie, úprava, mazanie) pre kurátora a admina
 * a recenzie a screenshoty prihlásených používateľov.
 *
 * @package App\Controllers
 */
class GameController extends BaseController
{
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

        // recenzie a screenshoty – stačí byť prihlásený (kontrola vlastníka je priamo v akciách)
        if (in_array($action, ['saveReview', 'deleteReview', 'uploadScreenshot', 'deleteScreenshot'], true)) {
            return $this->user->isLoggedIn();
        }

        // všetko ostatné – správa katalógu
        return $this->user->isLoggedIn() && $this->user->canManageCatalog();
    }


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
            'genres' => Genre::getAll(null, [], 'name ASC'),
            'platforms' => Platform::getAll(null, [], 'name ASC'),
            'ratings' => $ratings
        ]);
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
        // Záložka z URL (&tab=screenshots) – povolená je len pevná hodnota, inak recenzie.
        $tab = $request->get('tab') === 'screenshots' ? 'screenshots' : 'reviews';

        return $this->html($this->detailData($this->findGame($request), tab: $tab));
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
        if (ImageUpload::isSelected($cover)) {
            $fileName = ImageUpload::store($cover, Game::COVER_FILE_PREFIX);
            if ($fileName === null) {
                throw new HttpException(500, 'Cover image could not be saved on the server.');
            }
            $oldCover = $game->getCoverImage();
            $game->setCoverImage($fileName);
        }

        $game->save();
        $game->syncGenres($genreIds);
        $game->syncPlatforms($platformIds);

        if ($oldCover !== null && $oldCover !== $game->getCoverImage()) {
            ImageUpload::delete($oldCover, Game::COVER_FILE_PREFIX);
        }

        return $this->redirect($this->url('game.manage'));
    }


    /**
     * Zmaže hru (POST: id). Recenzie, väzby na žánre a platformy, záznamy v knižniciach a screenshoty sa zmažú
     * v databáze automaticky (ON DELETE CASCADE). Súbory coveru a screenshotov na disku databáza nezmaže,
     * preto si ich názvy treba načítať ešte pred zmazaním hry a zmazať ich potom.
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
        // Mazanie len cez POST – GET požiadavku by mohol vyvolať aj obyčajný odkaz alebo obrázok na cudzej stránke.
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $game = $this->findGame($request);
        $fileName = $game->getCoverImage();
        $screenshots = GameImage::findForGame($game->getId());
        $game->delete();
        ImageUpload::delete($fileName, Game::COVER_FILE_PREFIX);
        foreach ($screenshots as $screenshot) {
            ImageUpload::delete($screenshot->getFileName(), GameImage::SCREENSHOT_FILE_PREFIX);
        }

        if ($request->wantsJson()) {
            return $this->json(['deleted' => true, 'count' => Game::getCount()]);
        }
        return $this->redirect($this->url('game.manage'));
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
     * Zmaže recenziu (POST: review_id). Zmazať ju smie jej autor, alebo správca katalógu (kurátor, admin).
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
     * Nahrá screenshot k hre (POST: id hry, súbor screenshot, nepovinný description) – len pre prihlásených.
     *
     * Súbor je povinný a kontroluje ho ImageUpload (veľkosť, typ podľa obsahu). Pri chybe sa znova zobrazí
     * detail so záložkou Screenshots, chybami pri poliach a zadaným popisom – zlý súbor si môže vybrať
     * aj bežný používateľ, preto nestačí len odmietnuť požiadavku.
     *
     * @param Request $request HTTP požiadavka s údajmi z formulára.
     * @return Response Detail s chybami, alebo presmerovanie na záložku Screenshots.
     * @throws HttpException 405 – nie je to POST; 404 – hra neexistuje; 500 – súbor sa nepodarilo uložiť.
     */
    public function uploadScreenshot(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $game = $this->findGame($request);

        $errors = [];

        $file = $request->file('screenshot');
        if (!ImageUpload::isSelected($file)) {
            $errors['screenshot'] = 'Choose an image to upload.';
        } else {
            $fileError = ImageUpload::error($file, 'Screenshot');
            if ($fileError !== null) {
                $errors['screenshot'] = $fileError;
            }
        }

        $description = trim((string)$request->post('description'));
        if (mb_strlen($description) > GameImage::MAX_DESCRIPTION_LENGTH) {
            $errors['description'] = 'Description must not exceed '
                . GameImage::MAX_DESCRIPTION_LENGTH . ' characters.';
        }

        if (!empty($errors)) {
            return $this->html(
                $this->detailData(
                    $game,
                    tab: 'screenshots',
                    screenshotErrors: $errors,
                    screenshotDescription: $description
                ),
                'detail'
            );
        }

        $fileName = ImageUpload::store($file, GameImage::SCREENSHOT_FILE_PREFIX);
        if ($fileName === null) {
            throw new HttpException(500, 'Screenshot could not be saved on the server.');
        }

        $gameImage = new GameImage();
        $gameImage->setGameId($game->getId());
        $gameImage->setUserId($this->user->getId());
        $gameImage->setFileName($fileName);
        $gameImage->setDescription(Input::emptyToNull($description));
        $gameImage->setUploadedAt(date('Y-m-d'));
        $gameImage->save();

        return $this->redirect(
            $this->url('game.detail', ['id' => $game->getId(), 'tab' => 'screenshots']) . '#screenshots'
        );
    }


    /**
     * Zmaže screenshot (POST: screenshot_id) – smie autor alebo správca katalógu (kurátor, admin).
     *
     * Najprv sa zmaže riadok v databáze, až potom súbor: keby sa súbor nepodarilo zmazať, ostane na disku
     * nepoužitý súbor; opačné poradie by mohlo nechať v databáze screenshot bez obrázka.
     *
     * @param Request $request HTTP požiadavka s parametrom screenshot_id.
     * @return Response Presmerovanie na záložku Screenshots v detaile hry.
     * @throws HttpException 405 – nie je to POST; 404 – screenshot neexistuje; 403 – nie je autor ani správca.
     */
    public function deleteScreenshot(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $gameImage = GameImage::getOne((int)$request->post('screenshot_id'));

        if ($gameImage === null) {
            throw new HttpException(404, 'Screenshot not found');
        }

        if (!$gameImage->canBeDeletedBy($this->user->getIdentity())) {
            throw new HttpException(403, 'You can only delete your own screenshots.');
        }

        $gameId = $gameImage->getGameId();
        $fileName = $gameImage->getFileName();
        $gameImage->delete();
        ImageUpload::delete($fileName, GameImage::SCREENSHOT_FILE_PREFIX);

        return $this->redirect(
            $this->url('game.detail', ['id' => $gameId, 'tab' => 'screenshots']) . '#screenshots'
        );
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
            'genres' => Genre::getAll(null, [], 'name ASC'),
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

        // Cover je nepovinný – keď sa nevyberie, pri úprave ostane pôvodný
        if (ImageUpload::isSelected($cover)) {
            $coverError = ImageUpload::error($cover, 'Cover image');
            if ($coverError !== null) {
                $errors['cover'] = $coverError;
            }
        }

        return $errors;
    }


    /**
     * Pripraví dáta pre pohľad detailu hry. Používa ju detail(), saveReview() aj uploadScreenshot()
     * (pri chybe vo formulári), aby sa príprava dát neopakovala.
     *
     * Priemerné hodnotenie sa počíta z už načítaných recenzií, bez ďalšieho SQL dotazu.
     *
     * @param Game $game Hra, ktorej detail sa zobrazuje.
     * @param array<string, string> $reviewErrors Chyby z formulára recenzie (kľúč = názov poľa).
     * @param array{rating: int|string, content: string}|null $reviewForm Hodnoty formulára po chybe; null =
     *        vyplniť vlastnou recenziou prihláseného používateľa (ak existuje), inak prázdny formulár.
     * @param string $tab Aktívna záložka pod detailom: "reviews" alebo "screenshots".
     * @param array<string, string> $screenshotErrors Chyby z formulára screenshotu (kľúč = názov poľa).
     * @param string $screenshotDescription Popis zadaný vo formulári screenshotu (ostane vyplnený po chybe).
     * @return array<string, mixed> Dáta pre pohľad Game/detail.
     */
    private function detailData(
        Game $game,
        array $reviewErrors = [],
        ?array $reviewForm = null,
        string $tab = 'reviews',
        array $screenshotErrors = [],
        string $screenshotDescription = ''
    ): array {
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
            'tab' => $tab,
            'screenshots' => GameImage::findForGame($game->getId()),
            'screenshotErrors' => $screenshotErrors,
            'screenshotDescription' => $screenshotDescription,
        ];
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
}
