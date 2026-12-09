<?php
declare(strict_types=1);

namespace UMM\Pemweb\Core;

class Router
{
    private array $rute = [];

    public function get(string $path, array|callable $aksi): void    { $this->rute['GET'][$path] = $aksi; }
    public function post(string $path, array|callable $aksi): void   { $this->rute['POST'][$path] = $aksi; }
    public function put(string $path, array|callable $aksi): void    { $this->rute['PUT'][$path] = $aksi; }
    public function delete(string $path, array|callable $aksi): void { $this->rute['DELETE'][$path] = $aksi; }

    public function dispatch(string $method, string $path): void
    {
        $path = $path === '/' ? '/' : rtrim($path, '/');
        [$aksi, $params] = $this->cari($method, $path);

        if ($aksi === null) {
            if (str_starts_with($path, '/api')) {
                Json::kirim(['error' => 'Rute API tidak ditemukan.'], 404);
            }
            http_response_code(404);
            exit('404 - Rute tidak ditemukan.');
        }

        if (is_callable($aksi)) {
            $aksi($params);
            return;
        }

        [$kelas, $fungsi] = $aksi;
        (new $kelas())->$fungsi($params);
    }

    /** Cocokkan rute persis, lalu rute berparameter seperti /api/mahasiswa/{id}. */
    private function cari(string $method, string $path): array
    {
        $daftar = $this->rute[$method] ?? [];
        if (isset($daftar[$path])) {
            return [$daftar[$path], []];
        }
        foreach ($daftar as $pola => $aksi) {
            if (!str_contains($pola, '{')) {
                continue;
            }
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pola) . '$#';
            if (preg_match($regex, $path, $m)) {
                return [$aksi, array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY)];
            }
        }
        return [null, []];
    }
}
