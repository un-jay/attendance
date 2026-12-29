<?php

namespace App\Actions\Fortify;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    /** @param array<string, string> $input */
    public function create(array $input): User
    {
        $user = User::create(app(RegisterRequest::class)->safe(['name', 'email', 'password']));

        if (config('attendance.demo')) {
            $user->markEmailAsVerified();
        }

        return $user;
    }
}
