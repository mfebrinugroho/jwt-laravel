<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class TokenBlacklistService
{
  private const PREFIX = 'jwt:blacklist:';

  public function revoke(string $jti, int $expiresAt): void
  {
    if ($expiresAt <= 0) {
      return;
    }

    Cache::put(self::PREFIX . $jti, true, $expiresAt);
  }

  public function isRevoked(string $jti): bool
  {
    return Cache::has(self::PREFIX . $jti);
  }
}
