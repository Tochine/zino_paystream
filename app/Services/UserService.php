<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Exception;

class UserService
{
    /**
     * Create a new user.
     *
     * @throws Exception If a user with the provided email already exists.
     */
    public function createUser(array $data): User
    {
        if (User::where('email', $data['email'])->exists()) {
            throw new Exception('User with this email already exists.');
        }
        
        $user = User::create([
            'name'          => $data['name'],
            'email'         => $data['email'],
            'password'      => Hash::make($data['password']),
            'role'          => 'business',
            'business_name' => $data['business_name'] ?? null,
        ]);

        $token = $user->createToken('auth_token', ['*'], now()->addDays(30))->plainTextToken;

        $user->refresh();

        return $user;
    }
}