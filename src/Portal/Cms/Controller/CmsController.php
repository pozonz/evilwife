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
        $menuItems = UtilsService::getMenuItems($this->connection);

        $parts = $path === '' ? [] : explode('/', ltrim($path, '/'));
        $menuItemId = null;
        if (isset($parts[0])) {
            foreach ($menuItems as $item) {
                if ((string) $item->id === (string) $parts[0]) {
                    $menuItemId = (string) $item->id;
                    break;
                }
            }
        }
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

        $modelId = null;
        if ($menuItemId && isset($parts[1]) && $menuItemId === (string) ($parts[0] ?? '')) {
            foreach ($dataModels as $model) {
                if ((string) $model->id === (string) $parts[1]) {
                    $modelId = (string) $model->id;
                    break;
                }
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
