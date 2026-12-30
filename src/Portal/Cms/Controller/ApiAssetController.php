<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AsController]
#[IsGranted('ROLE_ADMIN')]
class ApiAssetController extends AbstractController
{
    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function dummyTree(): array
    {
        return [
            '' => [
                ['name' => 'CustomShopPhoto', 'type' => 'directory'],
                ['name' => 'WorkshopPhoto', 'type' => 'directory'],
                ['name' => 'Pages', 'type' => 'directory'],
                ['name' => 'Partners', 'type' => 'directory'],
                ['name' => 'Products', 'type' => 'directory'],
                [
                    'name' => 'product.jpg',
                    'type' => 'file',
                    'size' => 245760,
                    'mime' => 'image/jpeg',
                    'url' => 'https://images.unsplash.com/photo-1511379938544-c8f88a16d26f?w=400&h=300&fit=crop',
                    'id' => '9a48',
                ],
            ],
            'Products' => [
                ['name' => 'Traditional Vintage', 'type' => 'directory'],
                [
                    'name' => 'product.jpg',
                    'type' => 'file',
                    'size' => 245760,
                    'mime' => 'image/jpeg',
                    'url' => 'https://images.unsplash.com/photo-1511379938544-c8f88a16d26f?w=400&h=300&fit=crop',
                    'id' => '9a48',
                ],
            ],
            'Products/Traditional Vintage' => [
                [
                    'name' => 'guitar-front.jpg',
                    'type' => 'file',
                    'size' => 198432,
                    'mime' => 'image/jpeg',
                    'url' => 'https://images.unsplash.com/photo-1564186763535-ebb21ef5497a?w=400&h=300&fit=crop',
                    'id' => '7b21',
                ],
            ],
            'CustomShopPhoto' => [],
            'WorkshopPhoto' => [],
            'Pages' => [],
            'Partners' => [],
        ];
    }

    private function normalizePath(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');

        return $path;
    }

    private function pathLabel(string $path): string
    {
        return $path === '' ? 'Home' : basename(str_replace('/', DIRECTORY_SEPARATOR, $path));
    }

    /**
     * @return list<string>
     */
    private function collectFolderPaths(): array
    {
        $paths = [];
        foreach (array_keys($this->dummyTree()) as $path) {
            if ($path !== '') {
                $paths[] = $path;
            }
        }
        foreach ($this->dummyTree() as $base => $items) {
            foreach ($items as $item) {
                if (($item['type'] ?? '') !== 'directory') {
                    continue;
                }
                $name = (string) $item['name'];
                $paths[] = $base === '' ? $name : $base . '/' . $name;
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @param list<string> $segments
     */
    private function insertFolderPath(array &$node, array $segments, string $parentPath): void
    {
        if ($segments === []) {
            return;
        }

        $name = array_shift($segments);
        $path = $parentPath === '' ? $name : $parentPath . '/' . $name;
        $index = null;
        foreach ($node['children'] as $i => $child) {
            if ($child['name'] === $name) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            $node['children'][] = [
                'name' => $name,
                'path' => $path,
                'children' => [],
            ];
            $index = count($node['children']) - 1;
        }
        if ($segments !== []) {
            $this->insertFolderPath($node['children'][$index], $segments, $path);
        }
    }

    /**
     * @return array{name: string, path: string, children: list<array<string, mixed>>}
     */
    private function buildFolderTree(): array
    {
        $root = ['name' => 'Home', 'path' => '', 'children' => []];
        $paths = $this->collectFolderPaths();
        usort($paths, static fn (string $a, string $b): int => strlen($a) <=> strlen($b));
        foreach ($paths as $fullPath) {
            $this->insertFolderPath($root, explode('/', $fullPath), '');
        }

        return $root;
    }

    #[Route('/manage/api/assets/tree', name: 'manage_assets_tree', methods: ['GET'])]
    public function tree(): Response
    {
        return $this->json([
            'tree' => $this->buildFolderTree(),
        ]);
    }

    #[Route('/manage/api/assets/list', name: 'manage_assets_list', methods: ['GET'])]
    public function list(Request $request): Response
    {
        $path = $this->normalizePath((string) $request->query->get('path', ''));
        $tree = $this->dummyTree();
        $items = $tree[$path] ?? [];

        $entries = [];
        foreach ($items as $item) {
            if (($item['type'] ?? '') !== 'file') {
                continue;
            }
            $name = (string) $item['name'];
            $entries[] = [
                'name' => $name,
                'type' => 'file',
                'path' => $path === '' ? $name : $path . '/' . $name,
                'size' => (int) ($item['size'] ?? 0),
                'mime' => $item['mime'] ?? null,
                'url' => $item['url'] ?? null,
                'id' => $item['id'] ?? substr(md5($path . '/' . $name), 0, 4),
                'modifiedAt' => $item['modifiedAt'] ?? null,
            ];
        }

        usort($entries, static fn (array $a, array $b): int => strnatcasecmp((string) $a['name'], (string) $b['name']));

        return $this->json([
            'path' => $path,
            'segments' => $path === '' ? [] : explode('/', $path),
            'label' => $this->pathLabel($path),
            'items' => $entries,
        ]);
    }

    #[Route('/manage/api/assets/upload', name: 'manage_assets_upload', methods: ['POST'])]
    public function upload(Request $request): Response
    {
        $path = $this->normalizePath((string) $request->request->get('path', ''));
        $files = $request->files->all('files');
        if ($files === []) {
            $single = $request->files->get('files');
            $files = $single ? (is_array($single) ? $single : [$single]) : [];
        }

        return $this->json([
            'errors' => [],
            'path' => $path,
            'uploaded' => count($files),
            'message' => 'Upload accepted (dummy API — no files stored yet).',
        ]);
    }

    #[Route('/manage/api/assets/delete', name: 'manage_assets_delete', methods: ['POST'])]
    public function delete(Request $request): Response
    {
        $payload = json_decode($request->getContent(), true);
        $paths = is_array($payload['paths'] ?? null) ? $payload['paths'] : [];

        return $this->json([
            'errors' => [],
            'deleted' => count($paths),
            'message' => 'Delete accepted (dummy API).',
        ]);
    }

    #[Route('/manage/api/assets/mkdir', name: 'manage_assets_mkdir', methods: ['POST'])]
    public function mkdir(Request $request): Response
    {
        $payload = json_decode($request->getContent(), true);
        $path = $this->normalizePath((string) ($payload['path'] ?? ''));
        $name = trim((string) ($payload['name'] ?? ''));

        if ($name === '' || !preg_match('/^[a-zA-Z0-9._ -]+$/', $name)) {
            return $this->json([
                'errors' => ['name' => 'Invalid folder name.'],
            ], 400);
        }

        $full = $path === '' ? $name : $path . '/' . $name;

        return $this->json([
            'errors' => [],
            'path' => $full,
            'message' => 'Folder created (dummy API).',
        ]);
    }
}