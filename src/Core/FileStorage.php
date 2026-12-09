<?php
declare(strict_types=1);

namespace UMM\Pemweb\Core;

/**
 * File Storage: semua berkas upload disimpan di /storage/uploads/<kategori>/
 * (DI LUAR folder public) sehingga tidak bisa diakses langsung lewat URL.
 * Berkas hanya bisa diunduh lewat rute /berkas yang dijaga JWT.
 */
class FileStorage
{
    /** Aturan per kategori: ekstensi => MIME yang diizinkan, ukuran maksimum (byte). */
    private const ATURAN = [
        'foto'    => ['mime' => ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'], 'max' => 2 * 1024 * 1024],
        'silabus' => ['mime' => ['pdf' => 'application/pdf'], 'max' => 5 * 1024 * 1024],
    ];

    public static function kategoriValid(string $k): bool
    {
        return isset(self::ATURAN[$k]);
    }

    public static function dir(string $kategori): string
    {
        return BASE_PATH . '/storage/uploads/' . $kategori;
    }

    /**
     * Validasi & simpan berkas dari $_FILES[...].
     * @return array{0: ?string, 1: ?string} [namaTersimpan, pesanError]; keduanya null bila tidak ada berkas diunggah.
     */
    public static function simpan(?array $file, string $kategori): array
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        $aturan = self::ATURAN[$kategori];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [null, in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Ukuran berkas melebihi batas server.' : 'Upload gagal (kode ' . $file['error'] . ').'];
        }
        if ($file['size'] > $aturan['max']) {
            return [null, 'Ukuran berkas maksimal ' . ($aturan['max'] / 1024 / 1024) . ' MB.'];
        }

        // Cek MIME dari ISI berkas (bukan dari ekstensi / header klien yang bisa dipalsukan).
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext  = array_search($mime, $aturan['mime'], true);
        if ($ext === false) {
            return [null, 'Tipe berkas tidak diizinkan. Diizinkan: ' . implode(', ', array_keys($aturan['mime'])) . '.'];
        }
        if ($kategori === 'foto' && @getimagesize($file['tmp_name']) === false) {
            return [null, 'Berkas bukan gambar yang valid.'];
        }

        // Nama acak -> tidak bisa ditebak, tidak menimpa berkas lain, tanpa path traversal.
        $nama = bin2hex(random_bytes(16)) . '.' . $ext;
        $dir  = self::dir($kategori);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return [null, 'Folder penyimpanan tidak dapat dibuat.'];
        }
        $tujuan = $dir . '/' . $nama;
        $ok = is_uploaded_file($file['tmp_name'])
            ? move_uploaded_file($file['tmp_name'], $tujuan)
            : rename($file['tmp_name'], $tujuan);
        return $ok ? [$nama, null] : [null, 'Gagal menyimpan berkas.'];
    }

    public static function hapus(?string $nama, string $kategori): void
    {
        if ($nama === null || $nama === '' || !self::kategoriValid($kategori)) {
            return;
        }
        $path = self::dir($kategori) . '/' . basename($nama);
        if (is_file($path)) {
            unlink($path);
        }
    }

    /** Path absolut berkas (aman dari traversal) atau null bila tidak ada. */
    public static function path(string $kategori, string $nama): ?string
    {
        if (!self::kategoriValid($kategori) || !preg_match('/^[a-f0-9]{32}\.[a-z]{3,4}$/', $nama)) {
            return null;
        }
        $path = self::dir($kategori) . '/' . $nama;
        return is_file($path) ? $path : null;
    }

    public static function mime(string $path): string
    {
        return (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
    }
}
