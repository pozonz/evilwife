<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CmsController extends AbstractController
{
    #[Route('/manage{path}', name: 'manage', requirements: ['path' => '(/.*)?'], defaults: ['path' => ''], priority: -100)]
    public function main(string $path = ''): Response
    {
        return $this->render('@EvilWife/layout.twig', [
            'path' => ltrim($path, '/'),
        ]);
    }
}
