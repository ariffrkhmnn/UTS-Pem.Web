<?php
declare(strict_types=1);

namespace UMM\Pemweb\Controllers;

use PDOException;
use UMM\Pemweb\Core\Auth;
use UMM\Pemweb\Core\FileStorage;
use UMM\Pemweb\Core\Json;
use UMM\Pemweb\Model\MataKuliah;
use UMM\Pemweb\Repository\MataKuliahRepository;

/** REST API Mata Kuliah (JSON). Semua endpoint wajib header Authorization: Bearer <JWT>. */
class ApiMataKuliahController
{
    private MataKuliahRepository $repo;

    public function __construct()
    {
        Auth::guardApi();
        $this->repo = new MataKuliahRepository(require BASE_PATH . '/src/config/koneksi.php');
    }

    public function index(): void
    {
        Json::kirim(['data' => array_map([$this, 'format'], $this->repo->all())]);
    }

    public function show(array $p): void
    {
        Json::kirim(['data' => $this->format($this->ambil($p))]);
    }

    public function store(): void
    {
        $d = $this->input();
        $err = $this->validasi($d);
        $silabus = null;
        if ($err === []) {
            [$silabus, $e] = FileStorage::simpan($_FILES['silabus'] ?? null, 'silabus');
            $e !== null && $err['silabus'] = $e;
        }
        if ($err !== []) {
            Json::kirim(['error' => 'Validasi gagal.', 'errors' => $err], 422);
        }
        try {
            $id = $this->repo->save(new MataKuliah($d['kode'], $d['nama'], (int) $d['sks'], null, $silabus));
        } catch (PDOException $ex) {
            FileStorage::hapus($silabus, 'silabus');
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            Json::kirim(['error' => 'Kode sudah terdaftar.'], 409);
        }
        Json::kirim(['pesan' => 'Mata kuliah berhasil ditambahkan.', 'data' => $this->format($this->repo->find($id))], 201);
    }

    public function update(array $p): void
    {
        $lama = $this->ambil($p);
        $d = $this->input() + ['kode' => $lama['kode'], 'nama' => $lama['nama'], 'sks' => (string) $lama['sks']];
        $err = $this->validasi($d);
        $baru = null;
        if ($err === []) {
            [$baru, $e] = FileStorage::simpan($_FILES['silabus'] ?? null, 'silabus');
            $e !== null && $err['silabus'] = $e;
        }
        if ($err !== []) {
            Json::kirim(['error' => 'Validasi gagal.', 'errors' => $err], 422);
        }
        try {
            $this->repo->update(new MataKuliah($d['kode'], $d['nama'], (int) $d['sks'], (int) $lama['id'], $baru ?? $lama['silabus']));
        } catch (PDOException $ex) {
            FileStorage::hapus($baru, 'silabus');
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            Json::kirim(['error' => 'Kode sudah dipakai mata kuliah lain.'], 409);
        }
        $baru !== null && FileStorage::hapus($lama['silabus'], 'silabus');
        Json::kirim(['pesan' => 'Mata kuliah berhasil diperbarui.', 'data' => $this->format($this->repo->find((int) $lama['id']))]);
    }

    public function destroy(array $p): void
    {
        $lama = $this->ambil($p);
        $this->repo->delete((int) $lama['id']);
        FileStorage::hapus($lama['silabus'], 'silabus');
        Json::kirim(['pesan' => 'Mata kuliah berhasil dihapus.']);
    }

    // ---- helper ----
    private function ambil(array $p): array
    {
        $row = $this->repo->find((int) ($p['id'] ?? 0));
        $row ?? Json::kirim(['error' => 'Data tidak ditemukan.'], 404);
        return $row;
    }

    private function input(): array
    {
        $b = Json::body();
        $d = [];
        foreach (['kode', 'nama', 'sks'] as $k) {
            if (isset($b[$k])) {
                $d[$k] = trim((string) $b[$k]);
            }
        }
        if (isset($d['kode'])) {
            $d['kode'] = strtoupper($d['kode']);
        }
        return $d;
    }

    private function validasi(array $d): array
    {
        $e = [];
        if (!preg_match('/^[A-Z0-9]{3,10}$/', $d['kode'] ?? '')) {
            $e['kode'] = 'Kode wajib 3-10 karakter huruf/angka.';
        }
        if (mb_strlen($d['nama'] ?? '') < 3 || mb_strlen($d['nama'] ?? '') > 100) {
            $e['nama'] = 'Nama wajib 3-100 karakter.';
        }
        if (!ctype_digit($d['sks'] ?? '') || (int) $d['sks'] < 1 || (int) $d['sks'] > 6) {
            $e['sks'] = 'SKS wajib angka 1-6.';
        }
        return $e;
    }

    private function format(array $r): array
    {
        $r['silabus_url'] = $r['silabus'] ? '/berkas?k=silabus&f=' . $r['silabus'] : null;
        return $r;
    }
}
