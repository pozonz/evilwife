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

        $parts = $path === '' ? [] : explode('/', ltrim($path, '/'));
        $menuItemId = isset($parts[0]) && ctype_digit($parts[0]) ? $parts[0] : null;
        $modelId = $menuItemId && isset($parts[1]) ? $parts[1] : null;
        if (!$menuItemId && $menuItems) {
            $menuItemId = (string) $menuItems[0]->id;
        }

        $dataModels = [];
        foreach (UtilsService::getModels() as $model) {
            $accesses = array_map('strval', $model->accesses);
            if ($menuItemId && in_array((string) $menuItemId, $accesses, true)) {
                $dataModels[] = $model;
            }
        }

        return $this->render('@EvilWife/layout.twig', [
            'path' => ltrim($path, '/'),
            'menuItems' => $menuItems,
            'menuItemId' => $menuItemId,
            'modelId' => $modelId,
            'dataModels' => $dataModels,
        ]);
    }
}
