<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Pozo\EvilWife\Domain\Model\Dto\ModelBlock;
use Pozo\EvilWife\Domain\Model\Dto\ModelBlockField;
use Pozo\EvilWife\Domain\Model\Form\ModelBlockForm;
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
class ApiModelBlockController extends AbstractController
{
    public function __construct(
        private readonly ModelService $models,
    ) {}

    #[Route('/manage/api/model-blocks', name: 'manage_model_blocks')]
    public function list(): Response
    {
        return $this->json(UtilsService::getModelBlocks());
    }

    #[Route('/manage/api/model-block/{id}/schema', name: 'manage_model_block_schema', requirements: ['id' => '[a-z0-9-]*'])]
    public function schema(string $id): Response
    {
        $form = $this->createForm(ModelBlockForm::class, new ModelBlock(), [
            'csrf_protection' => false,
        ]);

        $data = UtilsService::getModelBlockById($id);
        if (!$data && $id === 'new') {
            $data = new ModelBlock();
            $data->id = Uuid::uuid4()->toString();
            $item = new ModelBlockField();
            $item->widget = 'Text';
            $data->items = [$item];
        }

        return $this->json([
            'schema' => ModelService::formToSchema($form),
            'data' => $data,
        ]);
    }

    #[Route('/manage/api/model-block/validate', name: 'manage_model_block_validate')]
    public function validate(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        if (is_array($data)) {
            $data['fileName'] = UtilsService::modelBlockFileName((string) ($data['title'] ?? ''));
        }
        $errors = $this->models->validate($data, ModelBlock::class, [NotBlank::class]);

        return $this->json([
            'errors' => $errors,
        ]);
    }

    #[Route('/manage/api/model-block/save', name: 'manage_model_block_save')]
    public function save(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        if (is_array($data)) {
            $data['id'] = $data['id'] ?? Uuid::uuid4()->toString();
            $data['fileName'] = UtilsService::modelBlockFileName((string) ($data['title'] ?? ''));
        }
        $errors = $this->models->validate($data, ModelBlock::class);

        $saved = null;
        if (!$errors && is_array($data)) {
            $saved = $this->models->unserialize($data, ModelBlock::class);
            UtilsService::writeModelBlock($saved);
        }

        return $this->json([
            'errors' => $errors,
            'data' => $saved,
        ]);
    }

    #[Route('/manage/api/model-block/{id}/delete', name: 'manage_model_block_delete', requirements: ['id' => '[a-z0-9-]*'], methods: ['POST'])]
    public function delete(string $id): Response
    {
        UtilsService::deleteModelBlock($id);

        return $this->json([
            'errors' => [],
        ]);
    }
}
