<?php

namespace App\Auth;

use App\Models\User;
use Framework\Auth\SessionAuthenticator;
use Framework\Core\IIdentity;

class AppAuthenticator extends SessionAuthenticator
{

    protected function authenticate(string $username, string $password): ?IIdentity
    {
        $user = User::findByUsername($username);
        if ($user && $user->verifyPassword($password)) {
            session_regenerate_id(true);
            return $user;
        }
        return null;
    }
}