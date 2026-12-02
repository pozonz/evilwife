<?php

namespace Pozo\EvilWife\Portal\Cms\Security;

use Scheb\TwoFactorBundle\Security\Http\Authentication\AuthenticationRequiredHandlerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class JsonAuthenticationRequiredHandler implements AuthenticationRequiredHandlerInterface
{
    public function onAuthenticationRequired(Request $request, TokenInterface $token): Response
    {
        if (
            str_starts_with($request->getPathInfo(), '/manage/api')
            || str_contains((string) $request->getContentTypeFormat(), 'json')
        ) {
            return new JsonResponse([
                'authenticated' => false,
                'twoFactorRequired' => true,
            ], Response::HTTP_UNAUTHORIZED);
        }

        return new RedirectResponse('/manage/2fa');
    }
}
