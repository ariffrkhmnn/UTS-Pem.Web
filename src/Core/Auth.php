<?php
declare(strict_types=1);

namespace UMM\Pemweb\Core;

use RuntimeException;

/**
 * Autentikasi berbasis JWT.
 *  - Web (browser): token disimpan di cookie HttpOnly bernama "token".
 *  - API: token dikirim lewat header "Authorization: Bearer <token>".
 */
class Auth
{
    public const COOKIE = 'token';
    private static ?array $user = null;

    public static function token(): ?string
    {
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($h === '' && function_exists('getallheaders')) {
            $h = getallheaders()['Authorization'] ?? '';
        }
        if (preg_match('/^Bearer\s+(\S+)$/i', $h, $m)) {
            return $m[1];
        }
        return $_COOKIE[self::COOKIE] ?? null;
    }

    /** Payload user dari token yang valid, atau null. */
    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        $token = self::token();
        if (!$token) {
            return null;
        }
        try {
            return self::$user = Jwt::decode($token);
        } catch (RuntimeException) {
            return null;
        }
    }

    public static function login(array $user): string
    {
        $token = Jwt::encode(['sub' => (int) $user['id'], 'username' => $user['username'], 'role' => $user['role'] ?? 'user']);
        setcookie(self::COOKIE, $token, [
            'expires'  => time() + Jwt::ttl(),
            'path'     => '/',
            'httponly' => true,       // tidak bisa dibaca JavaScript (anti-XSS)
            'samesite' => 'Lax',      // mitigasi CSRF
        ]);
        return $token;
    }

    public static function logout(): void
    {
        setcookie(self::COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        self::$user = null;
    }

    /** Penjaga halaman web: belum login -> redirect ke /login. */
    public static function guardWeb(): void
    {
        if (self::user() === null) {
            $_SESSION['flash'] = ['pesan' => 'Silakan login terlebih dahulu.', 'tipe' => 'gagal'];
            header('Location: /login');
            exit;
        }
    }

    /** Penjaga API: belum login -> 401 JSON. */
    public static function guardApi(): void
    {
        if (self::user() === null) {
            header('WWW-Authenticate: Bearer');
            Json::kirim(['error' => 'Unauthorized: token tidak ada, tidak valid, atau kedaluwarsa.'], 401);
        }
    }

    /** Untuk rute berkas: 401 teks bila belum login (cocok untuk <img> maupun klien API). */
    public static function guardApiOrWeb(): void
    {
        if (self::user() === null) {
            http_response_code(401);
            exit('401 - Token JWT tidak valid.');
        }
    }
}
