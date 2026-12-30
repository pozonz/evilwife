<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Pozo\EvilWife\Domain\Model\Dto\CmsSection;
use Pozo\EvilWife\Domain\Model\Form\CmsSectionForm;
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
class ApiCmsSectionController extends AbstractController
{
    public function __construct(
        private readonly ModelService $models,
    ) {}

    #[Route('/manage/api/cms-sections', name: 'manage_cms_sections', methods: ['GET'])]
    public function list(): Response
    {
        $items = [];
        foreach (UtilsService::getCmsSections() as $item) {
            $items[] = [
                'id' => (string) $item->id,
                'title' => (string) ($item->title ?? ''),
                'icon' => isset($item->icon) ? (string) $item->icon : null,
            ];
        }

        return $this->json($items);
    }

    #[Route('/manage/api/cms-section/{id}/schema', name: 'manage_cms_section_schema', requirements: ['id' => '[a-z0-9-]*'])]
    public function schema(string $id): Response
    {
        $form = $this->createForm(CmsSectionForm::class, new CmsSection(), [
            'csrf_protection' => false,
        ]);

        $data = UtilsService::getCmsSectionById($id);
        if (!$data && $id === 'new') {
            $data = new CmsSection();
            $data->id = Uuid::uuid4()->toString();
        }

        return $this->json([
            'schema' => ModelService::formToSchema($form),
            'data' => $data,
        ]);
    }

    #[Route('/manage/api/cms-section/validate', name: 'manage_cms_section_validate')]
    public function validate(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        $errors = $this->models->validate($data, CmsSection::class, [NotBlank::class]);

        return $this->json([
            'errors' => $errors,
        ]);
    }

    #[Route('/manage/api/cms-section/save', name: 'manage_cms_section_save')]
    public function save(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        if (is_array($data)) {
            $data['id'] = $data['id'] ?? Uuid::uuid4()->toString();
            if (($data['icon'] ?? '') === '') {
                $data['icon'] = null;
            }
        }
        $errors = $this->models->validate($data, CmsSection::class);

        $saved = null;
        if (!$errors && is_array($data)) {
            $saved = $this->models->unserialize($data, CmsSection::class);
            UtilsService::writeCmsSection($saved);
        }

        return $this->json([
            'errors' => $errors,
            'data' => $saved,
        ]);
    }

    #[Route('/manage/api/cms-section/{id}/delete', name: 'manage_cms_section_delete', requirements: ['id' => '[a-z0-9-]*'], methods: ['POST'])]
    public function delete(string $id): Response
    {
        UtilsService::deleteCmsSection($id);

        return $this->json([
            'errors' => [],
        ]);
    }
}