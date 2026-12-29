<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Doctrine\DBAL\Connection;
use Pozo\EvilWife\Domain\Service\UtilsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CmsController extends AbstractController
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    #[Route('/manage{path}', name: 'manage', requirements: ['path' => '(/.*)?'], defaults: ['path' => ''], priority: -100)]
    public function main(string $path = ''): Response
    {
        $menuItems = [];
        $class = UtilsService::getFullClass('MenuItem');
        if ($class) {
            $menuItems = $class::data($this->connection);
        }

        return $this->render('@EvilWife/layout.twig', [
            'path' => ltrim($path, '/'),
            'menuItems' => $menuItems,
        ]);
    }
}
