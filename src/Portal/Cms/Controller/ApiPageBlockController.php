<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Pozo\EvilWife\Domain\Model\Dto\PageBlock;
use Pozo\EvilWife\Domain\Model\Dto\PageBlockItem;
use Pozo\EvilWife\Domain\Model\Form\PageBlockForm;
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
class ApiPageBlockController extends AbstractController
{
    public function __construct(
        private readonly ModelService $models,
    ) {}

    #[Route('/manage/api/page-blocks', name: 'manage_page_blocks')]
    public function list(): Response
    {
        return $this->json(UtilsService::getPageBlocks());
    }

    #[Route('/manage/api/page-block/{id}/schema', name: 'manage_page_block_schema', requirements: ['id' => '[a-z0-9-]*'])]
    public function schema(string $id): Response
    {
        $form = $this->createForm(PageBlockForm::class, new PageBlock(), [
            'csrf_protection' => false,
        ]);

        $data = UtilsService::getPageBlockById($id);
        if (!$data && $id === 'new') {
            $data = new PageBlock();
            $data->id = Uuid::uuid4()->toString();
            $item = new PageBlockItem();
            $item->widget = 'Text';
            $data->items = [$item];
        }

        return $this->json([
            'schema' => ModelService::formToSchema($form),
            'data' => $data,
        ]);
    }

    #[Route('/manage/api/page-block/validate', name: 'manage_page_block_validate')]
    public function validate(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        if (is_array($data)) {
            $data['fileName'] = UtilsService::pageBlockFileName((string) ($data['title'] ?? ''));
        }
        $errors = $this->models->validate($data, PageBlock::class, [NotBlank::class]);

        return $this->json([
            'errors' => $errors,
        ]);
    }

    #[Route('/manage/api/page-block/save', name: 'manage_page_block_save')]
    public function save(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        if (is_array($data)) {
            $data['id'] = $data['id'] ?? Uuid::uuid4()->toString();
            $data['fileName'] = UtilsService::pageBlockFileName((string) ($data['title'] ?? ''));
        }
        $errors = $this->models->validate($data, PageBlock::class);

        $saved = null;
        if (!$errors && is_array($data)) {
            $saved = $this->models->unserialize($data, PageBlock::class);
            UtilsService::writePageBlock($saved);
        }

        return $this->json([
            'errors' => $errors,
            'data' => $saved,
        ]);
    }

    #[Route('/manage/api/page-block/{id}/delete', name: 'manage_page_block_delete', requirements: ['id' => '[a-z0-9-]*'], methods: ['POST'])]
    public function delete(string $id): Response
    {
        UtilsService::deletePageBlock($id);

        return $this->json([
            'errors' => [],
        ]);
    }
}
