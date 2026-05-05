<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class JwtService
{
    public function issue(User $user): string
    {
        $issuedAt = Carbon::now()->timestamp;
        $expiresAt = Carbon::now()->addMinutes((int) config('jwt.ttl'))->timestamp;

        return $this->encode([
            'iss' => config('jwt.issuer'),
            'iat' => $issuedAt,
            'exp' => $expiresAt,
            'sub' => (string) $user->id,
            'email' => $user->email,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function decode(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new InvalidArgumentException('Invalid token format.');
        }

        [$encodedHeader, $encodedPayload, $signature] = $parts;
        $expectedSignature = $this->sign($encodedHeader . '.' . $encodedPayload);

        if (!hash_equals($expectedSignature, $signature)) {
            throw new InvalidArgumentException('Invalid token signature.');
        }

        $payload = json_decode($this->base64UrlDecode($encodedPayload), true);
        if (!is_array($payload)) {
            throw new InvalidArgumentException('Invalid token payload.');
        }

        if (($payload['exp'] ?? 0) < Carbon::now()->timestamp) {
            throw new InvalidArgumentException('Token has expired.');
        }

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function encode(array $payload): string
    {
        $header = $this->base64UrlEncode(json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256',
        ], JSON_THROW_ON_ERROR));
        $body = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));

        return $header . '.' . $body . '.' . $this->sign($header . '.' . $body);
    }

    private function sign(string $value): string
    {
        return $this->base64UrlEncode(hash_hmac('sha256', $value, $this->secret(), true));
    }

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');

        if (str_starts_with($secret, 'base64:')) {
            return base64_decode(substr($secret, 7), true) ?: $secret;
        }

        return $secret;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/'), true) ?: '';
    }
}
