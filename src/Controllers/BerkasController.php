<?php
declare(strict_types=1);

namespace UMM\Pemweb\Controllers;

use UMM\Pemweb\Core\Auth;
use UMM\Pemweb\Core\FileStorage;

/** Menyajikan berkas dari storage — hanya untuk pemilik JWT yang valid. */
class BerkasController
{
    public function tampil(array $p = []): void
    {
        Auth::guardApiOrWeb();
        $kategori = (string) ($_GET['k'] ?? '');
        $nama     = (string) ($_GET['f'] ?? '');
        $path     = FileStorage::path($kategori, $nama);
        if ($path === null) {
            http_response_code(404);
            exit('Berkas tidak ditemukan.');
        }
        $mime = FileStorage::mime($path);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: ' . ($kategori === 'foto' ? 'inline' : 'inline') . '; filename="' . $nama . '"');
        readfile($path);
        exit;
    }
}
