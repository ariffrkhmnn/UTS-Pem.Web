<?php
declare(strict_types=1);

namespace UMM\Pemweb\Controllers;

use PDOException;
use UMM\Pemweb\Core\Auth;
use UMM\Pemweb\Core\FileStorage;
use UMM\Pemweb\Core\Json;
use UMM\Pemweb\Model\Mahasiswa;
use UMM\Pemweb\Repository\MahasiswaRepository;

/** REST API Mahasiswa (JSON). Semua endpoint wajib header Authorization: Bearer <JWT>. */
class ApiMahasiswaController
{
    private MahasiswaRepository $repo;

    public function __construct()
    {
        Auth::guardApi();
        $this->repo = new MahasiswaRepository(require BASE_PATH . '/src/config/koneksi.php');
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
        $foto = null;
        if ($err === []) {
            [$foto, $e] = FileStorage::simpan($_FILES['foto'] ?? null, 'foto');
            $e !== null && $err['foto'] = $e;
        }
        if ($err !== []) {
            Json::kirim(['error' => 'Validasi gagal.', 'errors' => $err], 422);
        }
        try {
            $id = $this->repo->save(new Mahasiswa($d['nim'], $d['nama'], $d['prodi'], null, $foto));
        } catch (PDOException $ex) {
            FileStorage::hapus($foto, 'foto');
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            Json::kirim(['error' => 'NIM sudah terdaftar.'], 409);
        }
        Json::kirim(['pesan' => 'Mahasiswa berhasil ditambahkan.', 'data' => $this->format($this->repo->find($id))], 201);
    }

    public function update(array $p): void
    {
        $lama = $this->ambil($p);
        $d = $this->input() + ['nim' => $lama['nim'], 'nama' => $lama['nama'], 'prodi' => $lama['prodi']];
        $err = $this->validasi($d);
        $baru = null;
        if ($err === []) {
            [$baru, $e] = FileStorage::simpan($_FILES['foto'] ?? null, 'foto');
            $e !== null && $err['foto'] = $e;
        }
        if ($err !== []) {
            Json::kirim(['error' => 'Validasi gagal.', 'errors' => $err], 422);
        }
        try {
            $this->repo->update(new Mahasiswa($d['nim'], $d['nama'], $d['prodi'], (int) $lama['id'], $baru ?? $lama['foto']));
        } catch (PDOException $ex) {
            FileStorage::hapus($baru, 'foto');
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            Json::kirim(['error' => 'NIM sudah dipakai mahasiswa lain.'], 409);
        }
        $baru !== null && FileStorage::hapus($lama['foto'], 'foto');
        Json::kirim(['pesan' => 'Mahasiswa berhasil diperbarui.', 'data' => $this->format($this->repo->find((int) $lama['id']))]);
    }

    public function destroy(array $p): void
    {
        $lama = $this->ambil($p);
        $this->repo->delete((int) $lama['id']);
        FileStorage::hapus($lama['foto'], 'foto');
        Json::kirim(['pesan' => 'Mahasiswa berhasil dihapus.']);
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
        foreach (['nim', 'nama', 'prodi'] as $k) {
            if (isset($b[$k])) {
                $d[$k] = trim((string) $b[$k]);
            }
        }
        return $d;
    }

    private function validasi(array $d): array
    {
        $e = [];
        if (!preg_match('/^\d{8,20}$/', $d['nim'] ?? '')) {
            $e['nim'] = 'NIM wajib angka 8-20 digit.';
        }
        if (mb_strlen($d['nama'] ?? '') < 3 || mb_strlen($d['nama'] ?? '') > 100) {
            $e['nama'] = 'Nama wajib 3-100 karakter.';
        }
        if (($d['prodi'] ?? '') === '' || mb_strlen($d['prodi']) > 100) {
            $e['prodi'] = 'Prodi wajib diisi (maks. 100 karakter).';
        }
        return $e;
    }

    private function format(array $r): array
    {
        $r['foto_url'] = $r['foto'] ? '/berkas?k=foto&f=' . $r['foto'] : null;
        return $r;
    }
}
