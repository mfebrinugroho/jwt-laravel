<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtAccessTokenService;
use App\Services\TokenBlacklistService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class JwtMiddleware
{
    public function __construct(
        private JwtAccessTokenService $accessTokenService,
        private TokenBlacklistService $blacklistService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        try {
            $payload = $this->accessTokenService->decode($token);

            if (($payload->type ?? null) !== 'access') {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid token type.',
                ], 401);
            }

            if ($this->blacklistService->isRevoked($payload->jti)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token sudah tidak berlaku'
                ], 401);
            }

            $user = User::select('id', 'name', 'email', 'created_at', 'updated_at')
                ->where('id', $payload->sub)
                ->first();

            if (! $user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak ditemukan.',
                ], 401);
            }

            Auth::setUser($user);

            $request->attributes->set('jwt_payload', $payload);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired access token.',
            ], 401);
        }

        return $next($request);
    }
}
