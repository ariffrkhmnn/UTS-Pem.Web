<?php
declare(strict_types=1);

namespace UMM\Pemweb\Core;

use RuntimeException;

/**
 * Implementasi JWT (JSON Web Token) algoritma HS256 tanpa library eksternal.
 * Format token: base64url(header) . base64url(payload) . base64url(signature)
 */
class Jwt
{
    public static function secret(): string
    {
        return getenv('JWT_SECRET') ?: 'ganti-secret-ini-di-production-minimal-32-karakter';
    }

    public static function ttl(): int
    {
        return (int) (getenv('JWT_TTL') ?: 3600); // detik
    }

    /** Buat token bertanda tangan. Klaim iat & exp ditambahkan otomatis. */
    public static function encode(array $payload): string
    {
        $now = time();
        $payload += ['iat' => $now, 'exp' => $now + self::ttl()];

        $header = self::b64(json_encode(['typ' => 'JWT', 'alg' => 'HS256'], JSON_THROW_ON_ERROR));
        $body   = self::b64(json_encode($payload, JSON_THROW_ON_ERROR));
        $sig    = self::b64(hash_hmac('sha256', "$header.$body", self::secret(), true));

        return "$header.$body.$sig";
    }

    /** Verifikasi tanda tangan + masa berlaku. Lempar RuntimeException bila tidak valid. */
    public static function decode(string $token): array
    {
        $bagian = explode('.', $token);
        if (count($bagian) !== 3) {
            throw new RuntimeException('Format token tidak valid.');
        }
        [$header, $body, $sig] = $bagian;

        $h = json_decode(self::unb64($header), true);
        if (!is_array($h) || ($h['alg'] ?? '') !== 'HS256') { // tolak alg lain (mis. "none")
            throw new RuntimeException('Algoritma token tidak didukung.');
        }

        $harapan = self::b64(hash_hmac('sha256', "$header.$body", self::secret(), true));
        if (!hash_equals($harapan, $sig)) { // perbandingan constant-time
            throw new RuntimeException('Tanda tangan token tidak valid.');
        }

        $payload = json_decode(self::unb64($body), true);
        if (!is_array($payload)) {
            throw new RuntimeException('Payload token rusak.');
        }
        if (!isset($payload['exp']) || (int) $payload['exp'] < time()) {
            throw new RuntimeException('Token sudah kedaluwarsa.');
        }
        return $payload;
    }

    private static function b64(string $d): string
    {
        return rtrim(strtr(base64_encode($d), '+/', '-_'), '=');
    }

    private static function unb64(string $d): string
    {
        return (string) base64_decode(strtr($d, '-_', '+/'), true);
    }
}
