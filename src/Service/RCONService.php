<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use xPaw\SourceQuery\SourceQuery;
use xPaw\SourceQuery\Exception\SocketException;
use xPaw\SourceQuery\Exception\AuthenticationException;

class RCONService
{
    public function __construct(
        #[Autowire(env: 'MC_SERVER_ADDRESS')]
        private readonly string $serverAddress,
        #[Autowire(env: 'MC_SERVER_PORT')]
        private readonly int $port,
        #[Autowire(env: 'MC_SERVER_PASSWORD')]
        #[\SensitiveParameter]
        private readonly string $serverPassword,
    ) {
    }

    public function execute(string $command): string
    {
        $query = new SourceQuery();

        try {
            $query->Connect($this->serverAddress, $this->port, 3, SourceQuery::SOURCE);
            $query->SetRconPassword($this->serverPassword);

            return $query->Rcon($command);
        } catch (SocketException|AuthenticationException $e) {
            throw new \RuntimeException('RCON command failed: '.$e->getMessage(), previous: $e);
        } finally {
            $query->Disconnect();
        }
    }
}
