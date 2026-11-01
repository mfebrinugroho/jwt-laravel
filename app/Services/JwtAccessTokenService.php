<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Str;

class JwtAccessTokenService
{
  private string $secret;
  private int $ttl;
  private string $algorithm;

  public function __construct()
  {
    $this->secret = config('jwt.access.secret');
    $this->ttl = config('jwt.access.ttl');
    $this->algorithm = config('jwt.access.algorithm');
  }

  public function generate(User $user): string
  {
    $jti = (string) Str::uuid();
    $now = now()->timestamp;
    $expiresAt = $now + $this->ttl;

    $payload = [
      'iss' => config('app.url'),
      'sub' => (string) $user->id,
      'jti' => $jti,
      'type' => 'access',
      'iat' => $now,
      'exp' => $expiresAt,
    ];

    $token = JWT::encode(
      $payload,
      $this->secret,
      $this->algorithm
    );

    return $token;
  }

  public function decode(string $token): object
  {
    return JWT::decode(
      $token,
      new Key($this->secret, $this->algorithm)
    );
  }
}
