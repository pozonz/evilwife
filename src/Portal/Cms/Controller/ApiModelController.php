<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Doctrine\DBAL\Connection;
use Pozo\EvilWife\Domain\Model\Dto\Model;
use Pozo\EvilWife\Domain\Model\Dto\ModelField;
use Pozo\EvilWife\Domain\Model\Form\ModelForm;
use Pozo\EvilWife\Domain\Service\ModelService;
use Pozo\EvilWife\Domain\Service\UtilsService;
use Ramsey\Uuid\Uuid;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\NotBlank;

#[AsController]
#[IsGranted('ROLE_ADMIN')]
class ApiModelController extends AbstractController
{
    public function __construct(
        private readonly ModelService $models,
        private readonly Connection $connection,
    ) {}

    #[Route('/manage/api/models', name: 'manage_models')]
    public function list(): Response
    {
        return $this->json(UtilsService::getModels());
    }

    #[Route('/manage/api/model/{modelId}/schema', name: 'manage_model_schema', requirements: ['modelId' => '[a-z0-9-]*'])]
    public function schema(string $modelId): Response
    {
        $accesses = [];
        $class = UtilsService::getFullClass('MenuItem');
        if ($class) {
            foreach ($class::data($this->connection) as $item) {
                $label = (string) $item->title;
                if (isset($accesses[$label])) {
                    $label .= ' (' . $item->id . ')';
                }
                $accesses[$label] = (string) $item->id;
            }
        }

        $form = $this->createForm(ModelForm::class, new Model(), [
            'csrf_protection' => false,
            'accesses' => $accesses,
        ]);

        $data = UtilsService::getModelById($modelId);
        if (!$data && $modelId === 'new') {
            $data = new Model();
            $data->id = Uuid::uuid4()->toString();
            $field = new ModelField();
            $field->label = 'Title';
            $field->field = 'title';
            $field->constraints = ['Required', 'Unique'];
            $data->fields = [$field];
        }

        return $this->json([
            'schema' => ModelService::formToSchema($form),
            'data' => $data,
        ]);
    }

    #[Route('/manage/api/model/validate', name: 'manage_model_validate')]
    public function validate(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        $errors = $this->models->validate($data, Model::class, [NotBlank::class]);

        return $this->json([
            'errors' => $errors,
        ]);
    }

    #[Route('/manage/api/model/save', name: 'manage_model_save')]
    public function save(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        $data['id'] = $data['id'] ?? Uuid::uuid4()->toString();
        $errors = $this->models->validate($data, Model::class);

        if (!$errors && is_array($data)) {
            $model = $this->models->unserialize($data, Model::class);
            UtilsService::writeDao($model);
            UtilsService::syncTable($model);
        }

        return $this->json([
            'errors' => $errors,
        ]);
    }

    #[Route('/manage/api/model/{modelId}/delete', name: 'manage_model_delete', requirements: ['modelId' => '[a-z0-9-]*'], methods: ['POST'])]
    public function delete(string $modelId): Response
    {
        $model = UtilsService::getModelById($modelId);
        if ($model) {
            UtilsService::deleteDao($model->className);
        }

        return $this->json([
            'errors' => [],
        ]);
    }
}
