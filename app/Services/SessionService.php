<?php

namespace App\Services;

use App\Models\Session;
use App\Models\User;
use Illuminate\Http\Request;

class SessionService
{
  public function createSession(User $user, array $refreshToken, Request $request)
  {
    return Session::create([
      'user_id'    => $user->id,
      'jti'        => $refreshToken['jti'],
      'token_hash' => hash('sha256', $refreshToken['token']),
      'ip_address' => $request->ip(),
      'user_agent' => $request->userAgent(),
      'expires_at' => now()->addSeconds(config('jwt.refresh.ttl')),
    ]);
  }

  public function getSession(string $jti, string $refreshTokenHash)
  {
    return Session::where('jti', $jti)
      ->where('token_hash', $refreshTokenHash)
      ->whereNull('revoked_at')
      ->first();
  }

  public function updateSession(string $jti)
  {
    return Session::where('jti', $jti)
      ->update(['revoked_at' => now()]);
  }
}
