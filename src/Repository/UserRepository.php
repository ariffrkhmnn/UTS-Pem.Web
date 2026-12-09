<?php
declare(strict_types=1);

namespace UMM\Pemweb\Repository;

use PDO;
use UMM\Pemweb\Model\User;

class UserRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findByUsername(string $username): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE username = :u');
        $st->execute(['u' => $username]);
        return $st->fetch() ?: null;
    }

    public function save(User $u): int
    {
        $st = $this->pdo->prepare('INSERT INTO users (username, password, role) VALUES (:u, :p, :r)');
        $st->execute(['u' => $u->username(), 'p' => $u->passwordHash(), 'r' => $u->role()]);
        return (int) $this->pdo->lastInsertId();
    }
}
