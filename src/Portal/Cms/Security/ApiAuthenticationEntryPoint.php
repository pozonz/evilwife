<?php

namespace Pozo\EvilWife\Portal\Cms\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

class ApiAuthenticationEntryPoint implements AuthenticationEntryPointInterface
{
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        if (str_starts_with($request->getPathInfo(), '/manage/api')) {
            return new JsonResponse([
                'authenticated' => false,
                'error' => 'Authentication required.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return new RedirectResponse('/manage/login');
    }
}
