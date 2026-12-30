<?php

namespace Pozo\EvilWife\Domain\Service;

use Cocur\Slugify\Slugify;
use Doctrine\DBAL\Connection;
use Pozo\EvilWife\Domain\Model\Dto\CmsSection;
use Pozo\EvilWife\Domain\Model\Dto\Model;
use Pozo\EvilWife\Domain\Model\Dto\ModelField;
use Pozo\EvilWife\Domain\Model\Dto\ModelBlock;
use Pozo\EvilWife\Domain\Model\Dto\ModelBlockField;
use Pozo\EvilWife\Domain\Repository\Dao;
use Pozo\EvilWife\Domain\Repository\Sql;
use Symfony\Component\Serializer\Encoder\JsonEncode;

class UtilsService
{
    public const FIELD_COLUMN = 'text COLLATE utf8mb4_unicode_ci DEFAULT NULL';

    /** @var list<string> */
    private const RESERVED_CMS_SECTION_IDS = ['admin', 'assets'];

    /**
     * @param $className
     * @return string|null
     */
    public static function getFullClass($className)
    {
        $fullClassNames = [
            "\\App\\Domain\\Data\\Dao\\{$className}\\{$className}",
            "\\Pozo\\EvilWife\\Domain\\Data\\Dao\\{$className}\\{$className}",
        ];
        foreach ($fullClassNames as $fullClassName) {
            if (class_exists($fullClassName)) {
                return $fullClassName;
            }
        }
        return null;
    }

    public static function getCmsSections(?Connection $connection = null): array
    {
        $items = self::getStoredCmsSections();

        $items[] = self::manualCmsSection('assets', 'Assets', 'fa-solid fa-photo-film');
        $items[] = self::manualCmsSection('admin', 'Admin', 'fa-solid fa-gear');

        return $items;
    }

    public static function getCmsSectionById(string $id): ?CmsSection
    {
        if (!preg_match('/^[a-z0-9-]+$/', $id) || self::isReservedCmsSectionId($id)) {
            return null;
        }

        $path = self::cmsSectionDir() . '/' . $id . '.json';
        if (!is_file($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data)) {
            return null;
        }

        return ModelService::getInstance()->unserialize($data, CmsSection::class);
    }

    /**
     * @return list<CmsSection>
     */
    public static function getStoredCmsSections(): array
    {
        $items = [];
        foreach (glob(self::cmsSectionDir() . '/*.json') ?: [] as $path) {
            $data = json_decode((string) file_get_contents($path), true);
            if (!is_array($data)) {
                continue;
            }
            $items[] = ModelService::getInstance()->unserialize($data, CmsSection::class);
        }

        usort($items, static function (CmsSection $a, CmsSection $b): int {
            if (ctype_digit($a->id) && ctype_digit($b->id)) {
                return (int) $a->id <=> (int) $b->id;
            }

            return strnatcasecmp($a->title, $b->title);
        });

        return $items;
    }

    public static function writeCmsSection(CmsSection $item): void
    {
        if (!preg_match('/^[a-z0-9-]+$/', $item->id) || self::isReservedCmsSectionId($item->id)) {
            return;
        }

        $dir = self::cmsSectionDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($dir . '/' . $item->id . '.json', self::jsonSource($item));
    }

    public static function deleteCmsSection(string $id): void
    {
        if (!preg_match('/^[a-z0-9-]+$/', $id) || self::isReservedCmsSectionId($id)) {
            return;
        }

        $path = self::cmsSectionDir() . '/' . $id . '.json';
        if (is_file($path)) {
            unlink($path);
        }
    }

    /**
     * @return array<string, string>
     */
    public static function cmsSectionAccessChoices(): array
    {
        $choices = [];
        foreach (self::getCmsSections() as $item) {
            $id = (string) $item->id;
            if ($id === 'admin') {
                continue;
            }
            $label = (string) ($item->title ?? $id);
            if (isset($choices[$label])) {
                $label .= ' (' . $id . ')';
            }
            $choices[$label] = $id;
        }

        return $choices;
    }

    public static function getModelByClass(string $className): ?Model
    {
        $models = self::getModels();
        foreach ($models as $model) {
            if ($model->className === $className) {
                return $model;
            }
        }
        return null;
    }

    public static function getModelById(string $id): ?Model
    {
        $models = self::getModels();
        foreach ($models as $model) {
            if ($model->id === $id) {
                return $model;
            }
        }
        return null;
    }

    public static function modelBlockFileName(string $title): string
    {
        $slug = (new Slugify())->slugify($title);
        return $slug === '' ? '' : 'block-' . $slug . '.twig';
    }

    public static function getModelBlockById(string $id): ?ModelBlock
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
            return null;
        }

        $path = self::modelBlockDir() . '/' . $id . '.json';
        if (!is_file($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (!is_array($data)) {
            return null;
        }

        return ModelService::getInstance()->unserialize($data, ModelBlock::class);
    }

    public static function getModelBlocks(): array
    {
        $blocks = [];
        foreach (glob(self::modelBlockDir() . '/*.json') ?: [] as $path) {
            $data = json_decode((string) file_get_contents($path), true);
            if (!is_array($data)) {
                continue;
            }
            $blocks[] = ModelService::getInstance()->unserialize($data, ModelBlock::class);
        }
        return $blocks;
    }

    /**
     * @return list<array{id: string, title: string, items: list<array<string, mixed>>}>
     */
    public static function modelBlockCatalog(?Connection $connection = null): array
    {
        $catalog = [];
        foreach (self::getModelBlocks() as $block) {
            $items = [];
            foreach ($block->items as $item) {
                if (!$item instanceof ModelBlockField || !preg_match('/^[a-z][A-Za-z0-9]*$/', $item->id)) {
                    continue;
                }
                $entry = [
                    'widget' => $item->widget,
                    'title' => $item->title,
                    'id' => $item->id,
                ];
                if ($connection && is_string($item->widget) && str_starts_with($item->widget, 'Choice') && is_string($item->sqlQuery) && trim($item->sqlQuery) !== '') {
                    $entry['choices'] = self::choicesFromQuery($connection, $item->sqlQuery);
                }
                $items[] = $entry;
            }
            $catalog[] = [
                'id' => $block->id,
                'title' => $block->title,
                'items' => $items,
            ];
        }

        return $catalog;
    }

    public static function writeModelBlock(ModelBlock $block): void
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $block->id)) {
            return;
        }

        $dir = self::modelBlockDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($dir . '/' . $block->id . '.json', self::jsonSource($block));
    }

    public static function deleteModelBlock(string $id): void
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
            return;
        }

        $path = self::modelBlockDir() . '/' . $id . '.json';
        if (is_file($path)) {
            unlink($path);
        }
    }

    public static function getModels(): array
    {
        $models = [];
        foreach (glob(self::daoDir('*') . '/Generated/*.json') as $path) {
            $data = json_decode(file_get_contents($path), true);
            if (!is_array($data)) {
                continue;
            }
            $models[] = ModelService::getInstance()->unserialize($data, Model::class);
        }
        return $models;
    }

    /**
     * Write the DAO source code
     * @param Model $model
     * @return void
     */
    public static function writeDao(Model $model): void
    {
        $className = $model->className;
        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $className)) {
            return;
        }

        $base = self::daoDir($className);
        $generated = $base . '/Generated';
        if (!is_dir($generated)) {
            mkdir($generated, 0775, true);
        }

        $classFile = $base . '/' . $className . '.php';
        if (!is_file($classFile)) {
            file_put_contents($classFile, self::daoSource($className));
        }

        $ormFile = $generated . '/' . $className . 'ORM.php';
        file_put_contents($ormFile, self::ormSource($model));

        $jsonFile = $generated . '/' . $className . '.json';
        file_put_contents($jsonFile, self::jsonSource($model));
    }

    public static function deleteDao(string $className): void
    {
        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $className)) {
            return;
        }

        $dir = self::daoDir($className);
        if (!is_dir($dir)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($dir);
    }

    /**
     * Sync the table with the model
     * @param Model $model
     * @return void
     */
    public static function syncTable(Model $model): void
    {
        $models = ModelService::getInstance();
        $tableName = (new Slugify(['trim' => false]))->slugify($model->className, '_');
        $sql = new Sql($models->connection(), $tableName);
        if (!$sql->exists()) {
            $sql->create();
        }
        $sql->sync(self::columnsFromModel($model));
    }

    /**
     * @param Model $model
     * @return array<string, string>
     */
    public static function columnsFromModel(Model $model): array
    {
        $columns = [];
        foreach ((new \ReflectionClass(Dao::class))->getProperties() as $property) {
            $comment = $property->getDocComment();
            if (!is_string($comment) || !preg_match('/#pz(\ )+(.*)/', $comment, $matches)) {
                continue;
            }
            $columns[$property->getName()] = $matches[2];
        }

        foreach ($model->fields as $field) {
            if (!$field instanceof ModelField) {
                continue;
            }
            $name = $field->field;
            if (!preg_match('/^[a-z][A-Za-z0-9]*$/', $name) || isset($columns[$name])) {
                continue;
            }
            $columns[$name] = self::FIELD_COLUMN;
        }

        return $columns;
    }

    /**
     * Get the DAO directory
     * @param string $className
     * @return string
     */
    /**
     * @return list<array{label: string, value: string}>
     */
    private static function choicesFromQuery(Connection $connection, string $sql): array
    {
        try {
            $rows = $connection->executeQuery($sql)->fetchAllAssociative();
        } catch (\Throwable) {
            return [];
        }

        $choices = [];
        foreach ($rows as $row) {
            $lower = array_change_key_case($row, CASE_LOWER);
            $value = $lower['key'] ?? $lower['id'] ?? null;
            if ($value === null) {
                continue;
            }
            $label = $lower['value'] ?? $lower['title'] ?? $value;
            $choices[] = [
                'label' => (string) $label,
                'value' => (string) $value,
            ];
        }

        return $choices;
    }

    private static function modelBlockDir(): string
    {
        return dirname(__DIR__) . '/Data/ModelBlock';
    }

    private static function cmsSectionDir(): string
    {
        return dirname(__DIR__) . '/Data/CmsSection';
    }

    private static function isReservedCmsSectionId(string $id): bool
    {
        return in_array($id, self::RESERVED_CMS_SECTION_IDS, true);
    }

    private static function manualCmsSection(string $id, string $title, string $icon): \stdClass
    {
        $section = new \stdClass();
        $section->id = $id;
        $section->title = $title;
        $section->icon = $icon;

        return $section;
    }

    /**
     * @return array<string, string>
     */
    public static function sqlChoiceLabels(Connection $connection, string $sql): array
    {
        $choices = [];
        foreach (self::choicesFromQuery($connection, $sql) as $row) {
            $choices[$row['label']] = $row['value'];
        }

        return $choices;
    }

    private static function daoDir(string $className): string
    {
        return dirname(__DIR__) . '/Data/Dao/' . $className;
    }

    /**
     * Generate the DAO source code
     * @param string $className
     * @return string
     */
    private static function daoSource(string $className): string
    {
        return <<<PHP
<?php

namespace Pozo\\EvilWife\\Domain\\Data\\Dao\\{$className};

use Pozo\\EvilWife\\Domain\\Data\\Dao\\{$className}\\Generated\\{$className}ORM;

class {$className} extends {$className}ORM
{
}

PHP;
    }

    /**
     * Generate the ORM source code
     * @param Model $model
     * @return string
     */
    private static function ormSource(Model $model): string
    {
        $className = $model->className;
        $properties = '';
        $seen = [];
        $notBlank = false;
        $unique = false;
        foreach ($model->fields as $field) {
            if (!$field instanceof ModelField) {
                continue;
            }
            $name = $field->field;
            if (!preg_match('/^[a-z][A-Za-z0-9]*$/', $name) || isset($seen[$name])) {
                continue;
            }
            $seen[$name] = true;
            $attributes = '';
            if (in_array('Required', $field->constraints, true)) {
                $notBlank = true;
                $attributes .= "    #[Assert\\NotBlank]\n";
            }
            if (in_array('Unique', $field->constraints, true)) {
                $unique = true;
                $attributes .= "    #[ContraintUnqiue]\n";
            }
            $column = self::FIELD_COLUMN;
            $properties .= <<<PHP

    /**
     * #pz {$column}
     */
{$attributes}    public \${$name};

PHP;
        }

        $uses = "use Pozo\\EvilWife\\Domain\\Repository\\Dao;\n";
        if ($unique) {
            $uses .= "use Pozo\\EvilWife\\Domain\\Model\\Form\\Constraints\\ContraintUnqiue;\n";
        }
        if ($notBlank) {
            $uses .= "use Symfony\\Component\\Validator\\Constraints as Assert;\n";
        }

        return <<<PHP
<?php

namespace Pozo\\EvilWife\\Domain\\Data\\Dao\\{$className}\\Generated;

{$uses}
class {$className}ORM extends Dao
{{$properties}
}

PHP;
    }

    /**
     * Generate the JSON source code
     * @param Model $model
     * @return string
     */
    private static function jsonSource(object $model): string
    {
        return ModelService::getInstance()->serializer->serialize($model, 'json', [
            JsonEncode::OPTIONS => JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        ]) . "\n";
    }
}