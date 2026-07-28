<?php

namespace App\Service;

use App\Entity\MCLink;
use App\Entity\User;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class AuthentikService
{
    private HTTPClientInterface $client;

    public function __construct(
        #[Autowire(env: 'AUTHENTIK_ENDPOINT')]
        private readonly string $url,
        #[Autowire(env: 'AUTHENTIK_KEY')]
        private readonly string $key,
        #[Autowire(env: 'AUTHENTIK_MINECRAFT_GROUP')]
        private readonly string $groupUid,
        #[Autowire(env: 'csv:AUTHENTIK_BANNED_GROUPS')]
        private readonly array $bannedGroups
    ) {
        $client = HttpClient::create();
        $this->client = $client->withOptions([
            'base_uri' => $this->url,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->key,
                'Content-Type' => 'application/json'
            ]
        ]);
    }

    public function getUserFromUuid(string $uuid): ?string
    {
        $response = $this->client->request('GET', 'core/users/', [
            'query' => ['uuid' => $uuid]
        ]);
        return $response->toArray()['results'][0]['pk'];
    }

    public function writeMCUser(MCLink $link, User $user): void
    {
        $id = $this->getUserFromUuid($user->getOidcSub());
        $current = $this->client
            ->request('GET', "core/users/{$id}/")
            ->toArray();

        $groups = $current['groups'];
        $groups[] = $this->groupUid;

        $groups = $current['groups'];
        if (!in_array($this->groupUid, $groups, true)) {
            $groups[] = $this->groupUid;
        }

        $attributes = $current['attributes'] ?? [];
        $attributes['minecraft'] = [
            'uuid' => $link->uuid,
            'datestamp' => new \DateTimeImmutable()->format(DATE_ATOM)
        ];
        $this->client->request('PATCH', "core/users/{$id}/", [
            'json' => [
                'attributes' => $attributes,
                'groups' => $groups
            ]
        ]);
    }

    public function isUserBannedFromMC(MCLink $user): bool
    {
        $id = $this->getUserFromUuid($user->userSub->toString());
        $current = $this->client
            ->request('GET', "core/users/{$id}/")
            ->toArray();
        foreach ($current['groups'] as $g) {
            if (in_array($g, $this->bannedGroups)) {
                return true;
            }
        }
        return false;
    }
}
