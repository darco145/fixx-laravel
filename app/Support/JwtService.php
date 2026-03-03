<?php

namespace App\Support;

class JwtService
{
    public static function encode(array $payload, string $secret): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $segments = [
            self::b64(json_encode($header, JSON_UNESCAPED_SLASHES)),
            self::b64(json_encode($payload, JSON_UNESCAPED_SLASHES)),
        ];

        $signingInput = implode('.', $segments);
        $signature = hash_hmac('sha256', $signingInput, $secret, true);
        $segments[] = self::b64($signature);

        return implode('.', $segments);
    }

    public static function decode(string $jwt, string $secret): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new \RuntimeException('Invalid token format.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        $expected = self::b64(hash_hmac('sha256', $encodedHeader.'.'.$encodedPayload, $secret, true));

        if (!hash_equals($expected, $encodedSignature)) {
            throw new \RuntimeException('Invalid token signature.');
        }

        $payload = json_decode(self::b64Decode($encodedPayload), true);
        if (!is_array($payload)) {
            throw new \RuntimeException('Invalid token payload.');
        }

        if (isset($payload['exp']) && time() >= (int) $payload['exp']) {
            throw new \RuntimeException('Token expired.');
        }

        return $payload;
    }

    private static function b64(string $input): string
    {
        return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
    }

    private static function b64Decode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder > 0) {
            $input .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($input, '-_', '+/')) ?: '';
    }
}
