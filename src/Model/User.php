<?php
declare(strict_types=1);

namespace UMM\Pemweb\Model;

class User
{
    public function __construct(
        private string $username,
        private string $passwordHash,
        private string $role = 'user',
        private ?int $id = null,
    ) {
    }

    public function id(): ?int { return $this->id; }
    public function username(): string { return $this->username; }
    public function passwordHash(): string { return $this->passwordHash; }
    public function role(): string { return $this->role; }
}
