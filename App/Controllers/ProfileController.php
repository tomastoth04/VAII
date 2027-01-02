<?php

namespace App\Controllers;

use App\Configuration;
use App\Helpers\ImageUpload;
use App\Models\Game;
use App\Models\GameImage;
use App\Models\Genre;
use App\Models\Platform;
use App\Models\Review;
use App\Models\User;
use App\Models\UserGame;
use Framework\Core\BaseController;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class ProfileController
 *
 * Verejné profily používateľov: údaje účtu, avatar, obľúbené, štatistiky knižnice a záložky Reviews | Screenshots.
 * Profil si môže pozrieť ktokoľvek (aj neprihlásený), meniť ho (avatar, obľúbené) smie len jeho vlastník –
 * akcie na úpravu pracujú vždy s prihláseným používateľom, nikdy s ID z formulára.
 *
 * @package App\Controllers
 */
class ProfileController extends BaseController
{
    /**
     * Zobrazenie profilu je verejné; úpravy (avatar, obľúbené) smie len prihlásený používateľ.
     *
     * @param Request $request HTTP požiadavka.
     * @param string $action Názov požadovanej akcie.
     * @return bool True, ak má používateľ k akcii prístup.
     */
    public function authorize(Request $request, string $action): bool
    {
        if ($action === 'index') {
            return true;
        }
        return $this->user->isLoggedIn();
    }


    /**
     * Zobrazí profil používateľa: s parametrom id cudzí (alebo vlastný) profil, bez neho profil prihláseného.
     *
     * @param Request $request HTTP požiadavka s nepovinnými parametrami id a tab.
     * @return Response HTML stránka profilu, alebo presmerovanie na prihlásenie (bez id a neprihlásený).
     * @throws HttpException 404 – používateľ s daným id neexistuje.
     */
    public function index(Request $request): Response
    {
        $id = $request->get('id');

        if ($id !== null) {
            $profileUser = User::getOne((int)$id);
            if ($profileUser === null) {
                throw new HttpException(404, 'User not found');
            }
        } elseif ($this->user->isLoggedIn()) {
            // $this->user je obal AppUser – samotný model User (s avatarom, obľúbenými…) vráti getIdentity()
            $profileUser = $this->user->getIdentity();
        } else {
            return $this->redirect(Configuration::LOGIN_URL);
        }

        // Záložka z URL (&tab=screenshots) – povolená je len pevná hodnota, inak recenzie.
        $tab = $request->get('tab') === 'screenshots' ? 'screenshots' : 'reviews';

        return $this->html($this->profileData($profileUser, $tab));
    }


    /**
     * Nahrá nový profilový obrázok prihláseného používateľa (POST: súbor avatar).
     *
     * Kontrolu súboru (veľkosť, typ podľa obsahu) robí ImageUpload. Pri chybe sa znova zobrazí profil s chybou
     * pri poli. Starý obrázok sa zmaže až po uložení nového – keby uloženie zlyhalo, používateľ o avatar nepríde.
     *
     * @param Request $request HTTP požiadavka so súborom.
     * @return Response Profil s chybou, alebo presmerovanie na nastavenia profilu.
     * @throws HttpException 405 – nie je to POST; 500 – súbor sa nepodarilo uložiť.
     */
    public function uploadAvatar(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        // Vždy prihlásený používateľ – nikdy ID z formulára (cudzí avatar sa zmeniť nedá).
        $me = $this->user->getIdentity();

        $file = $request->file('avatar');
        $error = ImageUpload::isSelected($file)
            ? ImageUpload::error($file, 'Profile picture')
            : 'Choose an image to upload.';
        if ($error !== null) {
            return $this->html($this->profileData($me, errors: ['avatar' => $error]), 'index');
        }

        $fileName = ImageUpload::store($file, User::AVATAR_FILE_PREFIX);
        if ($fileName === null) {
            throw new HttpException(500, 'Profile picture could not be saved on the server.');
        }

        $oldAvatar = $me->getAvatar();
        $me->setAvatar($fileName);
        $me->save();
        ImageUpload::delete($oldAvatar, User::AVATAR_FILE_PREFIX);

        return $this->redirectToSettings();
    }


    /**
     * Odstráni profilový obrázok prihláseného používateľa (POST) – profil potom ukazuje prvé písmeno mena.
     *
     * @param Request $request HTTP požiadavka.
     * @return Response Presmerovanie na nastavenia profilu.
     * @throws HttpException 405 – nie je to POST.
     */
    public function removeAvatar(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $me = $this->user->getIdentity();
        $fileName = $me->getAvatar();
        $me->setAvatar(null);
        $me->save();
        ImageUpload::delete($fileName, User::AVATAR_FILE_PREFIX);

        return $this->redirectToSettings();
    }


    /**
     * Uloží obľúbenú hru, žáner a platformu prihláseného používateľa
     * (POST: favorite_game_id, favorite_genre_id, favorite_platform_id; prázdna hodnota = nič).
     *
     * Každé vybrané ID sa overí v databáze – podstrčené neexistujúce ID by inak skončilo chybou
     * cudzieho kľúča (500). Pri chybe sa neuloží nič a profil sa zobrazí s chybou.
     *
     * @param Request $request HTTP požiadavka s údajmi z formulára.
     * @return Response Profil s chybou, alebo presmerovanie na nastavenia profilu.
     * @throws HttpException 405 – nie je to POST.
     */
    public function saveFavorites(Request $request): Response
    {
        if (!$request->isPost()) {
            throw new HttpException(405);
        }

        $me = $this->user->getIdentity();

        // Pole formulára => model, v ktorom musí vybrané ID existovať. $modelClass::getOne() zavolá
        // statickú metódu triedy uloženej v premennej (Game::getOne(), Genre::getOne()…).
        $fields = [
            'favorite_game_id' => Game::class,
            'favorite_genre_id' => Genre::class,
            'favorite_platform_id' => Platform::class,
        ];

        $ids = [];
        foreach ($fields as $field => $modelClass) {
            $value = trim((string)$request->post($field));
            $ids[$field] = $value === '' ? null : (int)$value;

            if ($ids[$field] !== null && $modelClass::getOne($ids[$field]) === null) {
                return $this->html(
                    $this->profileData($me, errors: ['favorites' => 'Some of the selected favorites do not exist.']),
                    'index'
                );
            }
        }

        $me->setFavoriteGameId($ids['favorite_game_id']);
        $me->setFavoriteGenreId($ids['favorite_genre_id']);
        $me->setFavoritePlatformId($ids['favorite_platform_id']);
        $me->save();

        return $this->redirectToSettings();
    }


    /**
     * Pripraví dáta pre pohľad Profile/index – používa ju index() a neskôr aj akcie na úpravu pri chybe.
     *
     * Zoznamy hier, žánrov a platforiem pre výber obľúbených sa načítajú len pre vlastný profil
     * (cudzí profil formulár nezobrazuje).
     *
     * @param User $profileUser Používateľ, ktorého profil sa zobrazuje.
     * @param string $tab Aktívna záložka: "reviews" alebo "screenshots".
     * @param array<string, string> $errors Chyby z formulárov profilu (kľúč = názov poľa).
     * @return array<string, mixed> Dáta pre pohľad Profile/index.
     */
    private function profileData(User $profileUser, string $tab = 'reviews', array $errors = []): array
    {
        $isOwnProfile = $this->user->isLoggedIn() && $this->user->getId() === $profileUser->getId();

        return [
            'profileUser' => $profileUser,
            'isOwnProfile' => $isOwnProfile,
            'tab' => $tab,
            'reviews' => Review::findForUser($profileUser->getId()),
            'screenshots' => GameImage::findForUser($profileUser->getId()),
            'statistics' => $this->statistics($profileUser),
            'errors' => $errors,
            'games' => $isOwnProfile ? Game::getAll(null, [], 'title ASC') : [],
            'genres' => $isOwnProfile ? Genre::getAll(null, [], 'name ASC') : [],
            'platforms' => $isOwnProfile ? Platform::getAll(null, [], 'name ASC') : [],
        ];
    }


    /**
     * Spočíta štatistiky knižnice používateľa (zobrazujú sa verejne).
     *
     * @param User $profileUser Používateľ, ktorého štatistiky sa počítajú.
     * @return array{statusCounts: array<string, int>, hoursPlayed: int} Počet hier v každom stave
     *         (kľúč = stav z UserGame::STATUSES) a celkový čas hrania v knižnici v hodinách.
     */
    private function statistics(User $profileUser): array
    {
        $userId = $profileUser->getId();

        $statusCounts = [];
        foreach (array_keys(UserGame::STATUSES) as $status) {
            $statusCounts[$status] = UserGame::getCount('user_id = ? AND status = ?', [$userId, $status]);
        }

        // Nezadaný čas hrania (null) sa počíta ako 0.
        $hoursPlayed = array_sum(array_map(
            fn(UserGame $entry) => $entry->getHoursPlayed() ?? 0,
            UserGame::findLibrary($userId)
        ));

        return [
            'statusCounts' => $statusCounts,
            'hoursPlayed' => $hoursPlayed,
        ];
    }


    /**
     * Presmeruje na vlastný profil k formulárom (kotva #profile-settings) – po každej úprave profilu.
     *
     * @return Response Presmerovanie.
     */
    private function redirectToSettings(): Response
    {
        return $this->redirect($this->url('profile.index') . '#profile-settings');
    }
}
