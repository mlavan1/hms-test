<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

class AuthenticateUser
{
    public function __invoke(Request $request): ?User
    {
        $request->validate([
            Fortify::username() => ['required', 'string'],
            'password'          => ['required', 'string'],
        ]);

        $user = User::where(Fortify::username(), $request->input(Fortify::username()))->first();

        if (! $user) {
            throw ValidationException::withMessages([
                Fortify::username() => 'The email address is incorrect.',
            ]);
        }

        // Get raw hashed password directly from DB (bypass 'hashed' cast)
        $rawPassword = DB::table('users')
            ->where(Fortify::username(), $request->input(Fortify::username()))
            ->value('password');

        if (! Hash::check($request->input('password'), $rawPassword)) {
            throw ValidationException::withMessages([
                'password' => 'The password is incorrect.',
            ]);
        }

        return $user;
    }
}