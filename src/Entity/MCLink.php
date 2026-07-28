<?php

namespace App\Entity;

use DateTimeInterface;
use Symfony\Component\Uid\Uuid;

class MCLink
{
    public function __construct(
        public readonly Uuid $uuid,
        public readonly string $username,
        public readonly string $authCode,
        public readonly DateTimeInterface $createdAt,
        public readonly ?int $userId = null,
        public readonly ?Uuid $userSub = null
    ) {}

    public function isLinked(): bool
    {
        return (bool) $this->userSub;
    }
}
