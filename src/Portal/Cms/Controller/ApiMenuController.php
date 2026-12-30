<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Pozo\EvilWife\Domain\Model\Dto\MenuItem;
use Pozo\EvilWife\Domain\Model\Form\MenuItemForm;
use Pozo\EvilWife\Domain\Service\ModelService;
use Pozo\EvilWife\Domain\Service\UtilsService;
use Ramsey\Uuid\Uuid;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\NotBlank;

#[AsController]
#[IsGranted('ROLE_ADMIN')]
class ApiMenuController extends AbstractController
{
    public function __construct(
        private readonly ModelService $models,
    ) {}

    #[Route('/manage/api/menu-items', name: 'manage_menu_items', methods: ['GET'])]
    public function list(): Response
    {
        $items = [];
        foreach (UtilsService::getMenuItems() as $item) {
            $items[] = [
                'id' => (string) $item->id,
                'title' => (string) ($item->title ?? ''),
                'icon' => isset($item->icon) ? (string) $item->icon : null,
            ];
        }

        return $this->json($items);
    }

    #[Route('/manage/api/menu-item/{id}/schema', name: 'manage_menu_item_schema', requirements: ['id' => '[a-z0-9-]*'])]
    public function schema(string $id): Response
    {
        $form = $this->createForm(MenuItemForm::class, new MenuItem(), [
            'csrf_protection' => false,
        ]);

        $data = UtilsService::getMenuItemById($id);
        if (!$data && $id === 'new') {
            $data = new MenuItem();
            $data->id = Uuid::uuid4()->toString();
        }

        return $this->json([
            'schema' => ModelService::formToSchema($form),
            'data' => $data,
        ]);
    }

    #[Route('/manage/api/menu-item/validate', name: 'manage_menu_item_validate')]
    public function validate(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        $errors = $this->models->validate($data, MenuItem::class, [NotBlank::class]);

        return $this->json([
            'errors' => $errors,
        ]);
    }

    #[Route('/manage/api/menu-item/save', name: 'manage_menu_item_save')]
    public function save(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        if (is_array($data)) {
            $data['id'] = $data['id'] ?? Uuid::uuid4()->toString();
            if (($data['icon'] ?? '') === '') {
                $data['icon'] = null;
            }
        }
        $errors = $this->models->validate($data, MenuItem::class);

        $saved = null;
        if (!$errors && is_array($data)) {
            $saved = $this->models->unserialize($data, MenuItem::class);
            UtilsService::writeMenuItem($saved);
        }

        return $this->json([
            'errors' => $errors,
            'data' => $saved,
        ]);
    }

    #[Route('/manage/api/menu-item/{id}/delete', name: 'manage_menu_item_delete', requirements: ['id' => '[a-z0-9-]*'], methods: ['POST'])]
    public function delete(string $id): Response
    {
        UtilsService::deleteMenuItem($id);

        return $this->json([
            'errors' => [],
        ]);
    }
}
