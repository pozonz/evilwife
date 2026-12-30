<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Doctrine\DBAL\Connection;
use Pozo\EvilWife\Domain\Service\UtilsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AsController]
#[IsGranted('ROLE_ADMIN')]
class ApiMenuController extends AbstractController
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    #[Route('/manage/api/menu-items', name: 'manage_menu_items', methods: ['GET'])]
    public function list(): Response
    {
        $items = [];
        foreach (UtilsService::getMenuItems($this->connection) as $item) {
            $items[] = [
                'id' => (string) $item->id,
                'title' => (string) ($item->title ?? ''),
                'icon' => isset($item->icon) ? (string) $item->icon : null,
            ];
        }

        return $this->json($items);
    }
}
