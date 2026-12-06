<?php

namespace Pozo\EvilWife\Domain\Service;

use Cocur\Slugify\Slugify;
use Pozo\EvilWife\Domain\Model\Dto\Model;
use Pozo\EvilWife\Domain\Model\Dto\ModelField;
use Pozo\EvilWife\Domain\Repository\Sql;
use Symfony\Component\Serializer\Encoder\JsonEncode;

class UtilsService
{
    private static ?self $instance = null;

    public function __construct()
    {
        self::$instance = $this;
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * @param $className
     * @return string|null
     */
    static public function getFullClass($className)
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

    public function getModelByClass(string $className): ?Model
    {
        $models = $this->getModels();
        foreach ($models as $model) {
            if ($model->className === $className) {
                return $model;
            }
        }
        return null;
    }

    public function getModelById(string $id): ?Model
    {
        $models = $this->getModels();
        foreach ($models as $model) {
            if ($model->id === $id) {
                return $model;
            }
        }
        return null;
    }

    public function getModels(): array
    {
        $models = [];
        foreach (glob($this->daoDir('*') . '/Generated/*.json') as $path) {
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
    public function writeDao(Model $model): void
    {
        $className = $model->className;
        if (!preg_match('/^[A-Z][A-Za-z0-9]*$/', $className)) {
            return;
        }

        $base = $this->daoDir($className);
        $generated = $base . '/Generated';
        if (!is_dir($generated)) {
            mkdir($generated, 0775, true);
        }

        $classFile = $base . '/' . $className . '.php';
        if (!is_file($classFile)) {
            file_put_contents($classFile, $this->daoSource($className));
        }

        $ormFile = $generated . '/' . $className . 'ORM.php';
        file_put_contents($ormFile, $this->ormSource($model));

        $jsonFile = $generated . '/' . $className . '.json';
        file_put_contents($jsonFile, $this->jsonSource($model));
    }

    /**
     * Sync the table with the model
     * @param Model $model
     * @return void
     */
    public function syncTable(Model $model): void
    {
        $models = ModelService::getInstance();
        $tableName = (new Slugify(['trim' => false]))->slugify($model->className, '_');
        $sql = new Sql($models->connection(), $tableName);
        if (!$sql->exists()) {
            $sql->create();
        }
        $sql->sync($models->columnsFromModel($model));
    }

    /**
     * Get the DAO directory
     * @param string $className
     * @return string
     */
    private function daoDir(string $className): string
    {
        return dirname(__DIR__) . '/Data/Dao/' . $className;
    }

    /**
     * Generate the DAO source code
     * @param string $className
     * @return string
     */
    private function daoSource(string $className): string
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
    private function ormSource(Model $model): string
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
            $column = ModelService::FIELD_COLUMN;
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
    private function jsonSource(Model $model): string
    {
        return ModelService::getInstance()->serializer->serialize($model, 'json', [
            JsonEncode::OPTIONS => JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        ]) . "\n";
    }
}