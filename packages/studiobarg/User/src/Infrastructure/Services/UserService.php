<?php

namespace Studiobarg\User\Infrastructure\Services;

class UserService
{
    public static function changePassword($user, $password)
    {
        $user->password = bcrypt($password);
        $user->save();
    }
}

