<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthService
{
  public function __construct(
    private JwtAccessTokenService $accessTokenService,
    private JwtRefreshTokenService $refreshTokenService,
    private TokenBlacklistService $blacklistService,
    private SessionService $sessionService,
  ) {}

  public function login(array $data, Request $request): array
  {
    $user = User::where('email', $data['email'])
      ->select('id', 'name', 'email', 'password')
      ->first();

    if (! $user) {
      throw new AuthenticationException(
        'Email atau password salah.'
      );
    }

    $isPasswordValid = Hash::check($data['password'], $user->password);

    if (! $isPasswordValid) {
      throw new AuthenticationException(
        'Email atau password salah.'
      );
    }

    $accessToken = $this->accessTokenService->generate($user);
    $refreshToken = $this->refreshTokenService->generate($user);

    $this->sessionService->createSession($user, $refreshToken, $request);

    return [
      'user' => $user,
      'access_token' => $accessToken,
      'refresh_token' => $refreshToken['token'],
    ];
  }

  public function refresh(string $refreshToken): ?string
  {
    try {
      $payload = $this->refreshTokenService->decode($refreshToken);
    } catch (\Throwable $e) {
      return null;
    }

    if (($payload->type ?? null) !== 'refresh') {
      return null;
    }

    $refreshTokenHash = hash('sha256', $refreshToken);

    $session = $this->sessionService->getSession($payload->jti, $refreshTokenHash);

    if (! $session) {
      return null;
    }

    if ($session->expires_at->isPast()) {
      return null;
    }

    $user = User::where('id', $session->user_id)
      ->select('id', 'name', 'email')
      ->first();

    if (! $user) {
      return null;
    }

    $accessToken = $this->accessTokenService->generate($user);

    return $accessToken;
  }

  public function logout(string $refreshToken, string $accessToken = null): void
  {
    if ($refreshToken) {
      $payloadRefresh = $this->refreshTokenService->decode($refreshToken);

      if (($payloadRefresh->type ?? null) !== 'refresh') {
        return;
      }

      $this->sessionService->updateSession($payloadRefresh->jti);
    }

    if ($accessToken) {
      try {
        $payloadAccess = $this->accessTokenService->decode($accessToken);

        if (($payloadAccess->type ?? null) !== 'access') {
          return;
        }

        $expiresAt = $payloadAccess->exp - time();

        $this->blacklistService->revoke($payloadAccess->jti, $expiresAt);
      } catch (\Throwable $e) {
        return;
      }
    }
  }
}
