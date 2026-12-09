<?php
declare(strict_types=1);

namespace UMM\Pemweb\Repository;

use PDO;
use UMM\Pemweb\Model\Mahasiswa;

class MahasiswaRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM mahasiswa ORDER BY id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM mahasiswa WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

<<<<<<< HEAD
    public function save(Mahasiswa $m): void
    {
        $st = $this->pdo->prepare('INSERT INTO mahasiswa (nim, nama, prodi) VALUES (:nim, :nama, :prodi)');
        $st->execute(['nim' => $m->nim(), 'nama' => $m->nama(), 'prodi' => $m->prodi()]);
=======
    public function save(Mahasiswa $m): int
    {
        $st = $this->pdo->prepare('INSERT INTO mahasiswa (nim, nama, prodi, foto) VALUES (:nim, :nama, :prodi, :foto)');
        $st->execute(['nim' => $m->nim(), 'nama' => $m->nama(), 'prodi' => $m->prodi(), 'foto' => $m->foto()]);
        return (int) $this->pdo->lastInsertId();
>>>>>>> dev-adi
    }

    public function update(Mahasiswa $m): void
    {
<<<<<<< HEAD
        $st = $this->pdo->prepare('UPDATE mahasiswa SET nim = :nim, nama = :nama, prodi = :prodi WHERE id = :id');
        $st->execute(['nim' => $m->nim(), 'nama' => $m->nama(), 'prodi' => $m->prodi(), 'id' => $m->id()]);
=======
        $st = $this->pdo->prepare('UPDATE mahasiswa SET nim = :nim, nama = :nama, prodi = :prodi, foto = :foto WHERE id = :id');
        $st->execute(['nim' => $m->nim(), 'nama' => $m->nama(), 'prodi' => $m->prodi(), 'foto' => $m->foto(), 'id' => $m->id()]);
>>>>>>> dev-adi
    }

    public function delete(int $id): void
    {
        $st = $this->pdo->prepare('DELETE FROM mahasiswa WHERE id = :id');
        $st->execute(['id' => $id]);
    }
}
