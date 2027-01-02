<?php

namespace App\Controllers;

use App\Configuration;
use App\Models\User;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\JsonResponse;
use Framework\Http\Responses\Response;

/**
 * Class AuthController
 *
 * Prihlásenie, odhlásenie a registrácia používateľov a kontrola voľného používateľského mena (AJAX).
 *
 * @package App\Controllers
 */
class AuthController extends BaseController
{
    /**
     * Všetky akcie sú verejné – prihlásenie a registrácia musia byť dostupné aj neprihlásenému.
     * Prihláseného používateľa presmerujú login() a register() samy.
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
     * Predvolená akcia controllera (?c=auth) – presmeruje na prihlásenie.
     *
     * @param Request $request HTTP požiadavka.
     * @return Response Presmerovanie na prihlasovaciu stránku.
     */
    public function index(Request $request): Response
    {
        return $this->redirect(Configuration::LOGIN_URL);
    }


    /**
     * Zobrazí prihlasovací formulár a spracuje prihlásenie.
     *
     * Po úspešnom prihlásení presmeruje na Home. Pri nesprávnom mene alebo hesle znova zobrazí formulár
     * so všeobecnou chybou (neprezrádza, či existuje meno) a s vyplneným menom. Už prihláseného používateľa
     * presmeruje na Home.
     *
     * @param Request $request HTTP požiadavka (pri POST s menom a heslom).
     * @return Response Formulár (prípadne s chybou), alebo presmerovanie na Home.
     */
    public function login(Request $request): Response
    {
        // Prihlásený používateľ sa nemá prihlasovať ani registrovať znova – pošleme ho na Home.
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('home.index'));
        }

        $logged = null;
        $username = '';
        if ($request->isPost() && $request->hasValue('submit')) {
            $username = (string)$request->post('username');
            $logged = $this->app->getAuthenticator()->login($username, (string)$request->post('password'));
            if ($logged) {
                return $this->redirect($this->url("home.index"));
            }
        }

        $message = $logged === false ? 'Incorrect username or password' : null;
        return $this->html(compact("message", "username"));
    }


    /**
     * Odhlási používateľa (ukončí jeho session) a presmeruje na Home.
     *
     * @param Request $request HTTP požiadavka.
     * @return Response Presmerovanie na Home.
     */
    public function logout(Request $request): Response
    {
        $this->app->getAuthenticator()->logout();
        return $this->redirect($this->url("home.index"));
    }


    /**
     * Zobrazí registračný formulár a spracuje registráciu nového používateľa.
     *
     * GET zobrazí prázdny formulár. POST skontroluje vstupy – pri chybách znova zobrazí formulár s chybami
     * pri jednotlivých poliach a s vyplneným menom a e-mailom. Ak sú vstupy v poriadku, vytvorí nového
     * používateľa a presmeruje na prihlásenie. Už prihláseného používateľa presmeruje na Home.
     *
     * @param Request $request HTTP požiadavka (pri POST s údajmi z formulára).
     * @return Response Formulár (prípadne s chybami), alebo presmerovanie po úspešnej registrácii.
     */
    public function register(Request $request): Response
    {
        // Prihlásený používateľ sa nemá prihlasovať ani registrovať znova – pošleme ho na Home.
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('home.index'));
        }

        $errors = [];
        $username = '';
        $email = '';

        if ($request->isPost() && $request->hasValue('submit')) {
            // (string) pre prípad, že pole vo formulári chýba a post() vráti null.
            // Meno a e-mail orežeme o medzery na okrajoch, heslá nie – medzera môže byť súčasťou hesla.
            $username = trim((string)$request->post('username'));
            $email = trim((string)$request->post('email'));
            $password = (string)$request->post('password');
            $passwordConfirm = (string)$request->post('password_confirm');

            $errors = $this->registrationErrors($username, $email, $password, $passwordConfirm);

            if (empty($errors)) {
                // Rolu nenastavujeme: model má predvolenú rolu "user" a z formulára ju nikdy nečítame
                // (ochrana pred mass assignment).
                $user = new User();
                $user->setUsername($username);
                $user->setEmail($email);
                $user->setPassword($password);
                $user->setCreatedAt(date('Y-m-d'));
                $user->save();

                $logged = $this->app->getAuthenticator()->login($username, $password);
                if ($logged) {
                    return $this->redirect($this->url("home.index"));
                }
                return $this->redirect($this->url('auth.login'));
            }
        }

        return $this->html(compact('errors', 'username', 'email'));
    }


    /**
     * AJAX: zistí, či je používateľské meno voľné (GET: username) – volá ho public/js/username-check.js
     * počas písania do registračného formulára.
     *
     * Je to len pomôcka pre používateľa; rozhodujúca kontrola prebehne v register() pri odoslaní formulára.
     *
     * @param Request $request HTTP požiadavka s parametrom username.
     * @return JsonResponse JSON {"available": true|false}; prázdne meno sa berie ako obsadené.
     */
    public function checkUsername(Request $request): JsonResponse
    {
        $username = trim((string)$request->get('username'));
        $available = $username !== '' && User::findByUsername($username) === null;
        return $this->json(['available' => $available]);
    }


    /**
     * Skontroluje údaje z registračného formulára.
     *
     * Pre každé pole vráti najviac jednu (prvú) chybu, preto sú podmienky spojené cez elseif.
     * Kontrola "už existuje" dáva používateľovi zrozumiteľnú hlášku; poslednou poistkou proti
     * duplicitám je UNIQUE v databáze.
     *
     * @param string $username Používateľské meno (orezané o medzery).
     * @param string $email E-mail (orezaný o medzery).
     * @param string $password Heslo.
     * @param string $passwordConfirm Potvrdenie hesla.
     * @return array<string, string> Chyby, kde kľúč je názov poľa a hodnota je hláška. Prázdne pole = bez chýb.
     */
    private function registrationErrors(
        string $username,
        string $email,
        string $password,
        string $passwordConfirm
    ): array {
        $errors = [];

        if ($username === '') {
            $errors['username'] = 'Username is required.';
        } elseif (!preg_match('/^' . User::USERNAME_PATTERN . '$/', $username)) {
            // ^ a $ = začiatok a koniec reťazca, [...] = povolené znaky, {3,50} = počet znakov
            $errors['username'] = 'Username must have 3–50 characters: letters, digits, dot, underscore or hyphen.';
        } elseif (User::findByUsername($username) !== null) {
            $errors['username'] = 'This username is already taken.';
        }

        if ($email === '') {
            $errors['email'] = 'Email is required.';
        } elseif (mb_strlen($email) > User::EMAIL_MAX_LENGTH) {
            $errors['email'] = 'Email must not exceed ' . User::EMAIL_MAX_LENGTH . ' characters.';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Invalid email format.';
        } elseif (User::findByEmail($email) !== null) {
            $errors['email'] = 'This email is already registered.';
        }

        if ($password === '') {
            $errors['password'] = 'Password is required.';
        } elseif (mb_strlen($password) < User::MIN_PASSWORD_LENGTH) {
            $errors['password'] = 'Password must be at least ' . User::MIN_PASSWORD_LENGTH . ' characters long.';
        }

        if ($passwordConfirm !== $password) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }

        return $errors;
    }
}
