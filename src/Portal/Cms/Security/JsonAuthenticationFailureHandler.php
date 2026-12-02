<?php

namespace Pozo\EvilWife\Portal\Cms\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

class JsonAuthenticationFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if (str_contains((string) $request->getContentTypeFormat(), 'json')) {
            return new JsonResponse([
                'authenticated' => false,
                'error' => $exception->getMessageKey(),
            ], Response::HTTP_UNAUTHORIZED);
        }

        return new RedirectResponse('/manage/2fa');
    }
}
