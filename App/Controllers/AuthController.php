<?php

namespace App\Controllers;

use App\Configuration;
use App\Models\User;
use Exception;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\JsonResponse;
use Framework\Http\Responses\Response;

/**
 * Class AuthController
 *
 * This controller handles authentication actions such as login, logout, and redirection to the login page. It manages
 * user sessions and interactions with the authentication system.
 *
 * @package App\Controllers
 */
class AuthController extends BaseController
{
    /**
     * Redirects to the login page.
     *
     * This action serves as the default landing point for the authentication section of the application, directing
     * users to the login URL specified in the configuration.
     *
     * @return Response The response object for the redirection to the login page.
     */
    public function index(Request $request): Response
    {
        return $this->redirect(Configuration::LOGIN_URL);
    }

    /**
     * Authenticates a user and processes the login request.
     *
     * This action handles user login attempts. If the login form is submitted, it attempts to authenticate the user
     * with the provided credentials. Upon successful login, the user is redirected to the home page.
     * If authentication fails, an error message is displayed on the login page.
     * An already logged-in user is redirected to the home page.
     *
     * @return Response The response object which can either redirect on success or render the login view with
     *                  an error message on failure.
     * @throws Exception If the parameter for the URL generator is invalid throws an exception.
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
     * Logs out the current user.
     *
     * This action terminates the user's session and redirects them to the home page.
     *
     * @return Response Redirect to the home page.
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
                // Rolu nenastavujeme: model má predvolenú rolu "user" a z formulára ju nikdy nečítame (mass assignment).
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
     * Skontroluje údaje z registračného formulára.
     *
     * Pre každé pole vráti najviac jednu (prvú) chybu, preto sú podmienky spojené cez elseif.
     * Kontrola "už existuje" dáva používateľovi zrozumiteľnú hlášku; poslednou poistkou proti
     * duplicitám je UNIQUE v databáze.
     *
     * @return array<string, string> Chyby, kde kľúč je názov poľa a hodnota je hláška. Prázdne pole = bez chýb.
     */
    private function registrationErrors(string $username, string $email, string $password, string $passwordConfirm): array
    {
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

    public function checkUsername(Request $request): JsonResponse
    {
        $username = trim((string)$request->get('username'));
        $available = $username !== '' && User::findByUsername($username) === null;
        return $this->json(['available' => $available]);
    }
}
