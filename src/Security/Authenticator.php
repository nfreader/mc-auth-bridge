<?php

namespace App\Security;

use App\Entity\User;
use App\Provider\TGOJResourceOwner;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use KnpU\OAuth2ClientBundle\Security\Authenticator\OAuth2Authenticator;
use League\OAuth2\Client\Provider\ResourceOwnerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * @see https://symfony.com/doc/current/security/custom_authenticator.html
 */
class Authenticator extends OAuth2Authenticator implements
    AuthenticationEntryPointInterface
{

    public function __construct(
        private readonly ClientRegistry $clientRegistry,
        private readonly EntityManagerInterface $em,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    /**
     * Called on every request to decide if this authenticator should be
     * used for the request. Returning `false` will cause this authenticator
     * to be skipped.
     */
    public function supports(Request $request): ?bool
    {
        return $request->attributes->get('_route') === 'auth.finish';
    }

    public function authenticate(Request $request): Passport
    {
        $client = $this->clientRegistry->getClient('auth');
        $accessToken = $this->fetchAccessToken($client);

        return new SelfValidatingPassport(
            new UserBadge($accessToken->getToken(), function () use ($client, $accessToken) {
                $resourceOwner = $client->fetchUserFromToken($accessToken);
                return $this->resolveUser($resourceOwner);
            })
        );
    }

    private function resolveUser(ResourceOwnerInterface $resourceOwner): User
    {
        $sub = $resourceOwner->getId();
        $claims = $resourceOwner->toArray();

        $repo = $this->em->getRepository(User::class);
        $user = $repo->findOneBy(['oidcSub' => $sub]);

        if ($user) {
            $user->setLastLogin(new \DateTimeImmutable());
            $user->setUsername($claims['preferred_username'] ?? $user->getEmail());
            $this->em->flush();
            return $user;
        }

        $user = new User();
        $user->setOidcSub($sub);
        $user->setUsername($claims['preferred_username'] ?? $user->getEmail());
//        $user->setRoles($this->mapGroupsToRoles($claims['groups'] ?? []));
        $user->setLastLogin(new \DateTimeImmutable());
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token,
        string $firewallName
    ): ?Response {
        $url = $request->getSession()->get('_security.main.target_path', null);
        if (!$url) {
            $url = $this->urlGenerator->generate('homepage');
        }
        return new RedirectResponse($url);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $data = [
            // you may want to customize or obfuscate the message first
            'message' => strtr($exception->getMessageKey(), $exception->getMessageData()),

            // or to translate this message
            // $this->translator->trans($exception->getMessageKey(), $exception->getMessageData())
        ];

        return new JsonResponse($data, Response::HTTP_UNAUTHORIZED);
    }

    public function start(
        Request $request,
        ?AuthenticationException $authException = null
    ): Response {
        return new RedirectResponse(
            '/auth',
            Response::HTTP_TEMPORARY_REDIRECT
        );
    }
}
