<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ApiAuthController extends AbstractController
{
    #[Route('/manage/api/me', name: 'manage_api_me', methods: ['GET'])]
    public function me(): Response
    {
        $authenticated = $this->isGranted('ROLE_ADMIN');

        return $this->json([
            'authenticated' => $authenticated,
            'twoFactorRequired' => $this->isGranted('IS_AUTHENTICATED_2FA_IN_PROGRESS'),
            'username' => $authenticated ? $this->getUser()?->getUserIdentifier() : null,
        ]);
    }

    #[Route('/manage/api/login', name: 'manage_api_login', methods: ['POST'])]
    public function login(): Response
    {
        if ($this->isGranted('IS_AUTHENTICATED_2FA_IN_PROGRESS')) {
            return $this->json([
                'authenticated' => false,
                'twoFactorRequired' => true,
            ]);
        }

        if (!$this->isGranted('IS_AUTHENTICATED_FULLY')) {
            return $this->json([
                'authenticated' => false,
                'error' => 'Invalid credentials.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $this->json([
            'authenticated' => true,
            'twoFactorRequired' => false,
            'username' => $this->getUser()?->getUserIdentifier(),
        ]);
    }

    public function twoFactorCheck(Request $request): Response
    {
        if ($request->isMethod('GET')) {
            return $this->redirect('/manage/2fa');
        }

        return $this->json([
            'authenticated' => false,
            'error' => 'Two-factor authentication is not in progress.',
        ], Response::HTTP_UNAUTHORIZED);
    }
}
