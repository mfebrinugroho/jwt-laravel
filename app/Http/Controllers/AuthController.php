<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\LoginResource;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService,
        private UserService $userService
    ) {}

    public function register(RegisterRequest $request)
    {
        $validatedData = $request->validated();

        $user = $this->userService->registerUser($validatedData);

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil',
            'data' => [
                'user' => new LoginResource($user),
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $validatedData = $request->validated();

        $tokens = $this->authService->login($validatedData, $request);

        $refreshCookie = cookie(
            'refresh_token',
            $tokens['refresh_token'],
            60 * 24 * 7,
            '/api/auth',
            null,
            app()->environment('production'),
            true,
            false,
            'lax',
        );

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'data' => [
                'accessToken' =>  $tokens['access_token'],
                'user' => new LoginResource($tokens['user'])
            ],
        ], 200)
            ->withCookie($refreshCookie)->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, proxy-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
                'Surrogate-Control' => 'no-store',
            ]);
    }

    public function refresh(Request $request)
    {
        $refreshToken = $request->cookie('refresh_token');

        if (! $refreshToken) {
            return response()->json([
                'success' => false,
                'message' => 'Refresh token tidak ditemukan.',
            ], 401);
        }

        $result = $this->authService->refresh($refreshToken);

        if (!$result) {
            return response()->json([
                'success' => false,
                'message' => 'Refresh token tidak valid atau sudah expired.',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Access token berhasil diperbarui',
            'data' => [
                'accessToken' => $result,
            ],
        ], 200)->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, proxy-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'Surrogate-Control' => 'no-store',
        ]);
    }

    public function logout(Request $request)
    {
        $refreshToken = $request->cookie('refresh_token');
        $accessToken = $request->bearerToken();

        $this->authService->logout($refreshToken, $accessToken);

        $forgetCookie = cookie()->forget('refresh_token', '/api/auth');

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil!',
        ], 200)->withCookie($forgetCookie)->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, proxy-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'Surrogate-Control' => 'no-store',
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'message' => 'Data profil berhasil didapatkan',
            'data' => new UserResource($user)

        ], 200);
    }
}
