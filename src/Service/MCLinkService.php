<?php

namespace App\Service;

use App\Entity\MCLink;
use App\Entity\User;
use App\Repository\MCLinkRepository;
use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;

class MCLinkService
{
    public function __construct(
        private MCLinkRepository $mcLinkRepository,
        private RCONService $rcon,
        #[Autowire(env: 'LINK_HMAC_KEY')]
        private string $hashSecret
    ) {}

    public function findLinkByUuid(Uuid $uuid): ?MCLink
    {
        return $this->mcLinkRepository->fetchByUuid($uuid);
    }

    public function getByCode(string $code): ?MCLink
    {
        $code = $this->hashCode($code);
        return $this->mcLinkRepository->fetchByCode($code);
    }

    public function linkAccount(MCLink $link, User $user): void
    {
        $this->mcLinkRepository->updateLinkWithUser($link, $user);
        $this->rcon->execute("/lp user {$link->uuid} parent add verified");
        $this->rcon->execute(
            "tellraw {$link->username} {\"text\":\"Your account is now linked!\",\"color\":\"green\"}"
        );
    }

    public function newLink(Uuid $uuid, string $username): string
    {
        $code = strtoupper(bin2hex(random_bytes(3)));
        $link = new MCLink(
            uuid: $uuid,
            username: $username,
            authCode: $this->hashCode($code),
            createdAt: new DateTimeImmutable(),
            userId: null,
            userSub: null
        );
        $this->mcLinkRepository->insertLink($link);
        return $code;
    }

    public function refreshCode(MCLink $link): string
    {
        $newCode = strtoupper(bin2hex(random_bytes(3)));
        $this->mcLinkRepository->updateCodeForLink(
            $link,
            $this->hashCode($newCode)
        );
        return $newCode;
    }

    private function hashCode(string $code): string
    {
        return hash_hmac('sha256', $code, $this->hashSecret);
    }
}
