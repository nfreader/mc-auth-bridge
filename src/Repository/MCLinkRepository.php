<?php

namespace App\Repository;

use App\Entity\MCLink;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Symfony\Component\Uid\Uuid;

class MCLinkRepository
{
    public function __construct(
        protected readonly Connection $connection
    ) {}

    public function insertLink(MCLink $link): void
    {
        $qb = $this->connection->createQueryBuilder();
        $qb
            ->insert('link')
            ->values([
                'uuid' => $qb->createNamedParameter($link->uuid->toBinary()),
                'username' => $qb->createNamedParameter($link->username),
                'code' => $qb->createNamedParameter($link->authCode),
                'createdAt' => $qb->createNamedParameter($link->createdAt->format(
                    'Y-m-d H:i:s'
                ))
            ])
            ->executeStatement();
    }

    public function updateCodeForLink(MCLink $link, string $newCode): void
    {
        $qb = $this->connection->createQueryBuilder();
        $qb
            ->update('link')
            ->set('code', $qb->createNamedParameter($newCode))
            ->where(
                'uuid = ' . $qb->createNamedParameter($link->uuid->toBinary())
            )
            ->executeStatement();
    }

    public function updateLinkWithUser(MCLink $link, User $user): void
    {
        $qb = $this->connection->createQueryBuilder();
        $qb
            ->update('link')
            ->set('user', $qb->createNamedParameter($user->getId()))
            ->set(
                'sub',
                $qb->createNamedParameter(
                    Uuid::fromString($user->getOidcSub())->toBinary()
                )
            )
            ->executeStatement();
    }

    public function fetchByUuid(Uuid $uuid): ?MCLink
    {
        $qb = $this->getBaseQuery();
        $result = $qb
            ->where(
                'uuid = ' . $qb->createNamedParameter($uuid->toBinary())
            )
            ->setMaxResults(1)
            ->fetchAssociative();
        if ($result) {
            return $this->parseRow($result);
        }
        return null;
    }

    public function fetchByCode(string $code): ?MCLink
    {
        $qb = $this->getBaseQuery();
        $result = $qb
            ->where(
                'code = ' . $qb->createNamedParameter($code)
            )
            ->setMaxResults(1)
            ->fetchAssociative();
        if ($result) {
            return $this->parseRow($result);
        }
        return null;
    }

    private function parseRow(array $result): MCLink
    {
        $sub = null;
        if ($result['sub']) {
            $sub = UUID::fromString($result['sub']);
        }
        return new MCLink(
            uuid: UUID::fromBinary($result['uuid']),
            username: $result['username'],
            authCode: $result['code'],
            createdAt: new DateTimeImmutable($result['createdAt']),
            userId: $result['user'],
            userSub: $sub
        );
    }

    private function getBaseQuery(): QueryBuilder
    {
        $qb = $this->connection->createQueryBuilder();
        return $qb
            ->select(
                'id',
                'uuid',
                'username',
                'code',
                'createdAt',
                'user',
                'sub'
            )
            ->from('link');
    }
}
