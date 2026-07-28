<?php

namespace App\Provider;

use League\OAuth2\Client\Provider\ResourceOwnerInterface;
use League\OAuth2\Client\Tool\ArrayAccessorTrait;

class AuthResourceOwner implements ResourceOwnerInterface
{
    use ArrayAccessorTrait;

    public function __construct(
        private readonly array $response = []
    )
    {
    }

    public function toArray(): array
    {
        return $this->response;
    }

    public function getId(): mixed
    {
        return $this->getValueByKey($this->response, 'sub');
    }
}
