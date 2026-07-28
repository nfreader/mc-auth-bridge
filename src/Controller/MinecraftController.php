<?php

namespace App\Controller;

use App\Entity\MCLink;
use App\Form\MinecraftLinkType;
use App\Service\AuthentikService;
use App\Service\MCLinkService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/mc', name: 'minecraft')]
final class MinecraftController extends AbstractController
{
    public function __construct(
        private readonly MCLinkService $mcLinkService,
        private readonly AuthentikService $authentikService
    ) {}

    #[Route('/start', name: '.auth')]
    public function start(Request $request): Response
    {
        $data = $request->getPayload();
        $uuid = Uuid::fromString($data->get('uuid'));
        $username = $data->get('username');
        //Okay, first, check and see if this uuid is in our database...
        if ($link = $this->mcLinkService->findLinkByUuid($uuid)) {
            //We found a link! Is it linked to a user account?
            if ($link->isLinked()) {
                //The link is linked! Are they banned?
                if ($this->authentikService->isUserBannedFromMC($link)) {
                    return $this->json(['status' => 'banned']);
                }
            } else {
                //Not linked to a user. We need to refresh the code
                $code = $this->mcLinkService->refreshCode($link);
                return $this->json(['code' => $code, 'status' => 'unlinked']);
            }
        }
        //No link! Lets generate a new one and respond with the code
        $code = $this->mcLinkService->newLink($uuid, $username);
        return $this->json(['code' => $code, 'status' => 'unlinked']);
    }

    #[Route('/link/{code}', name: '.link')]
    #[IsGranted('ROLE_USER')]
    public function link(string $code): Response
    {
        $link = $this->mcLinkService->getByCode($code);
        if (!$link) {
            throw new BadRequestException(
                'This linking code could not be found'
            );
        }
        if ($link->isLinked()) {
            throw new BadRequestException(
                'This minecraft account has already been linked'
            );
        }
        $this->mcLinkService->linkAccount($link, $this->getUser());
        $this->authentikService->writeMCUser($link, $this->getUser());
        return $this->render('base.html.twig');
    }
}
