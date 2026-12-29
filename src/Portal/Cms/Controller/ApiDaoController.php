<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Doctrine\DBAL\Connection;
use Pozo\EvilWife\Domain\Model\Dto\ModelField;
use Pozo\EvilWife\Domain\Model\Form\DAOForm;
use Pozo\EvilWife\Domain\Service\ModelService;
use Pozo\EvilWife\Domain\Service\UtilsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\NotBlank;

#[AsController]
#[IsGranted('ROLE_ADMIN')]
class ApiDaoController extends AbstractController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ModelService $models,
    ) {}

    #[Route('/manage/api/daos/{modelId}', name: 'manage_daos', requirements: ['modelId' => '[a-z0-9-]*'])]
    public function list(string $modelId): Response
    {
        $model = UtilsService::getModelById($modelId);
        $class = $model ? UtilsService::getFullClass($model->className) : null;
        $columns = [];
        $rows = [];

        if ($model && $class) {
            foreach ($model->fields as $field) {
                if ($field instanceof ModelField && $field->showInListingTable) {
                    $columns[] = [
                        'field' => $field->field,
                        'label' => $field->listingTitle ?: $field->label,
                        'width' => $field->listingWidth,
                    ];
                }
            }
            if (!$columns) {
                $columns[] = [
                    'field' => 'title',
                    'label' => 'Title',
                    'width' => null,
                ];
            }

            foreach ($class::data($this->connection) as $dao) {
                $row = ['id' => $dao->id];
                foreach ($columns as $column) {
                    $row[$column['field']] = $dao->{$column['field']} ?? null;
                }
                $rows[] = $row;
            }
        }

        return $this->json([
            'columns' => $columns,
            'rows' => $rows,
        ]);
    }

    #[Route('/manage/api/dao/{modelId}/{daoId}/schema', name: 'manage_dao_schema', requirements: ['modelId' => '[a-z0-9-]*', 'daoId' => '[a-z0-9-]*'])]
    public function schema(string $modelId, string $daoId): Response
    {
        $model = UtilsService::getModelById($modelId);
        $form = $this->createForm(DAOForm::class, null, [
            'fields' => $model->fields,
            'connection' => $this->connection,
            'csrf_protection' => false,
        ]);

        $class = UtilsService::getFullClass($model->className);
        $data = null;
        if ($class && $daoId === 'new') {
            $data = new $class($this->connection);
        } elseif ($class && ctype_digit($daoId)) {
            $data = $class::getById($this->connection, (int) $daoId);
        }

        return $this->json([
            'schema' => ModelService::formToSchema($form),
            'data' => $data,
        ]);
    }

    #[Route('/manage/api/dao/{modelId}/validate', name: 'manage_dao_validate', requirements: ['modelId' => '[a-z0-9-]*'])]
    public function validate(string $modelId, Request $request): Response
    {
        $model = UtilsService::getModelById($modelId);
        $class = $model ? UtilsService::getFullClass($model->className) : null;
        if (!$class) {
            throw new \Exception('Model not found');
        }

        $data = json_decode($request->getContent(), true);

        $errors = $this->models->validate($data, $class, [NotBlank::class]);

        return $this->json([
            'errors' => $errors,
        ]);
    }

    #[Route('/manage/api/dao/{modelId}/save', name: 'manage_dao_save', requirements: ['modelId' => '[a-z0-9-]*'])]
    public function save(string $modelId, Request $request): Response
    {
        $model = UtilsService::getModelById($modelId);
        $class = $model ? UtilsService::getFullClass($model->className) : null;
        if (!$class) {
            throw new \Exception('Model not found');
        }

        $data = json_decode($request->getContent(), true);      

        $errors = $this->models->validate($data, $class);
        $id = is_array($data) ? ($data['id'] ?? null) : null;

        if (!$errors && is_array($data)) {
            $dao = $this->models->unserialize($data, $class);
            $id = $dao->save();
        }

        return $this->json([
            'errors' => $errors,
            'id' => $id,
        ]);
    }

    #[Route('/manage/api/dao/{modelId}/{daoId}/delete', name: 'manage_dao_delete', requirements: ['modelId' => '[a-z0-9-]*', 'daoId' => '\d+'], methods: ['POST'])]
    public function delete(string $modelId, int $daoId): Response
    {
        $model = UtilsService::getModelById($modelId);
        $class = $model ? UtilsService::getFullClass($model->className) : null;
        $dao = $class ? $class::getById($this->connection, $daoId) : null;
        if ($dao) {
            $dao->delete();
        }

        return $this->json([
            'errors' => [],
        ]);
    }
}
