<?php

namespace App\Auth;

use App\Models\User;
use Framework\Auth\AppUser;
use Framework\Auth\SessionAuthenticator;
use Framework\Core\IIdentity;

/**
 * Autentifikácia používateľov aplikácie voči tabuľke users.
 *
 * Prihlásenie overí meno a heslo v databáze. Pri každej požiadavke sa prihlásený používateľ načíta z databázy
 * znova, aby sa zmena jeho roly (alebo zmazanie účtu) prejavila okamžite, nie až po novom prihlásení.
 */
class AppAuthenticator extends SessionAuthenticator
{
    /**
     * Prihlásený používateľ pre aktuálnu požiadavku. Framework volá getUser() počas jednej požiadavky
     * viackrát (kontrolér, layout…), takže sa z databázy načíta len raz.
     */
    private ?AppUser $currentUser = null;

    /**
     * Overí prihlasovacie údaje.
     *
     * Pri zlom mene aj zlom hesle vráti rovnako null, aby sa podľa odpovede nedalo zistiť, ktoré mená existujú.
     * Po úspešnom prihlásení vygeneruje nové ID session (ochrana proti session fixation).
     *
     * @param string $username Používateľské meno z prihlasovacieho formulára.
     * @param string $password Heslo v čitateľnej podobe; porovná sa s hashom v databáze cez password_verify().
     * @return IIdentity|null Prihlásený používateľ, alebo null pri nesprávnych údajoch.
     */
    protected function authenticate(string $username, string $password): ?IIdentity
    {
        $user = User::findByUsername($username);
        if ($user && $user->verifyPassword($password)) {
            session_regenerate_id(true);
            return $user;
        }
        return null;
    }


    /**
     * Vráti aktuálne prihláseného používateľa s údajmi načítanými z databázy.
     *
     * V session je uložený objekt User z času prihlásenia (môže mať starú rolu). Zo session preto použijeme
     * len ID a používateľa načítame z databázy. Ak bol medzičasom zmazaný, vráti neprihláseného používateľa.
     *
     * @return AppUser Prihlásený používateľ, alebo AppUser bez identity, ak nikto nie je prihlásený.
     */
    public function getUser(): AppUser
    {
        if ($this->currentUser === null) {
            $identity = parent::getUser()->getIdentity();
            if ($identity instanceof User) {
                $freshUser = User::getOne($identity->getId());
            } else {
                $freshUser = null;
            }
            $this->currentUser = new AppUser($freshUser);
        }
        return $this->currentUser;
    }
}
