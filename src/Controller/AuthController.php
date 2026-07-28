<?php

namespace App\Controller;

use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/auth', name: 'auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private ClientRegistry $clientRegistry
    ) {}

    #[Route('/', name: '')]
    public function index(): Response
    {
        return $this->clientRegistry->getClient('auth')->redirect();
    }

    #[Route('/finish', name: '.finish')]
    public function finish(): Response
    {
        throw new \Exception('Impossible route');
    }
}
