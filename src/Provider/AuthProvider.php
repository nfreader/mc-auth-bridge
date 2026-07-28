<?php

namespace App\Provider;

use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\ResourceOwnerInterface;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Tool\BearerAuthorizationTrait;
use Psr\Http\Message\ResponseInterface;

class AuthProvider extends AbstractProvider
{
    use BearerAuthorizationTrait;

    public string $authHost;

    // public function __construct(

    // ) {}

    public function getBaseAuthorizationUrl(): string
    {
        return $this->authHost . 'authorize/';
    }

    public function getBaseAccessTokenUrl(array $params): string
    {
        return $this->authHost . 'token/';
    }

    public function getResourceOwnerDetailsUrl(AccessToken $token): string
    {
        return $this->authHost . 'userinfo/';
    }

    protected function getDefaultScopes(): array
    {
        return ['openid email profile'];
    }

    protected function checkResponse(ResponseInterface $response, $data): void
    {
        if ($response->getStatusCode() >= 400) {
            throw AuthProviderException::clientException($response, $data);
        }
    }

    protected function createResourceOwner(
        array $response,
        AccessToken $token
    ): ResourceOwnerInterface {
        return new AuthResourceOwner($response);
    }
}
