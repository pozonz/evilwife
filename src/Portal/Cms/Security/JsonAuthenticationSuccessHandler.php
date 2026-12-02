<?php

namespace Pozo\EvilWife\Portal\Cms\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

class JsonAuthenticationSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function onAuthenticationSuccess(Request $request, TokenInterface $token): Response
    {
        if (str_contains((string) $request->getContentTypeFormat(), 'json')) {
            return new JsonResponse([
                'authenticated' => true,
                'twoFactorRequired' => false,
                'username' => $token->getUserIdentifier(),
            ]);
        }

        return new RedirectResponse('/manage/dashboard');
    }
}
