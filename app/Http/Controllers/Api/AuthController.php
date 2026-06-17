<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;



class AuthController extends Controller
{
    public function __construct(private UserService $userService) {}
    public function register(Request $request): JsonResponse
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'unique:users,email'],
            'password'      => ['required', Password::min(6)->mixedCase()->numbers()],
        ]);

        if($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        try {
            $user = $this->userService->createUser($data);

            $token = $user->createToken('auth_token', ['*'], now()->addDays(30))->plainTextToken;

            $user->refresh();

            return response()->json([
                'message' => 'User registered successfully',
                'user'    => $user,
                'token'   => $token,
            ], 201); 
        } catch (Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 409);
        }

    }

    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
           'email'    => ['required', 'email'],
            'password' => ['required', 'string'], 
        ]);

        if($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
 
        if (! Auth::attempt($data)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }
 
        $user = Auth::user();
 
        // if (! $user->is_active) {
        //     Auth::logout();
 
        //     return response()->json(['message' => 'Account is disabled. Contact support.'], 403);
        // }
 
        // $user->update(['last_login_at' => now()]);
 
        // Revoke previous tokens for this device (single session enforcement)
        $user->tokens()->where('name', 'auth_token')->delete();
        $token = $user->createToken('auth_token', ['*'], now()->addDays(30))->plainTextToken;
 
 
        return response()->json([
            'message' => 'Login successful.',
            'data'    => [
                'user'  => $user->only(['id', 'name', 'email', 'role', 'last_login_at']),
                'token' => $token,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponsecurrentAccessToken
    {
        $user = $request->user();
        $request->user()->currentAccessToken()->delete();
 
        return response()->json(['message' => 'Logged out successfully.']);
    }
 
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('wallet');
 
        return response()->json(['data' => $user]);
    }
}
