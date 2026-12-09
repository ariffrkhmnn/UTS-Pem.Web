<?php
declare(strict_types=1);

namespace UMM\Pemweb\Core;

class Json
{
    public static function kirim(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Baca body JSON (untuk POST/PUT API), jatuh ke $_POST bila bukan JSON. */
    public static function body(): array
    {
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($ct, 'application/json') !== false) {
            $d = json_decode((string) file_get_contents('php://input'), true);
            return is_array($d) ? $d : [];
        }
        return $_POST;
    }
}
