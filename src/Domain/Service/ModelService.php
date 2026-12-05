<?php

namespace Pozo\EvilWife\Domain\Service;

use Cocur\Slugify\Slugify;
use Doctrine\DBAL\Connection;
use Pozo\EvilWife\Domain\Model\Dto\Model;
use Pozo\EvilWife\Domain\Model\Dto\ModelField;
use Pozo\EvilWife\Domain\Model\Form\ModelForm;
use Pozo\EvilWife\Domain\Repository\Dao;
use Pozo\EvilWife\Domain\Repository\Sql;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\PropertyInfo\Extractor\PhpDocExtractor;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyInfoExtractor;
use Symfony\Component\Serializer\Encoder\JsonEncode;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\SerializerInterface;

class ModelService
{
    private const FIELD_COLUMN = 'text COLLATE utf8mb4_unicode_ci DEFAULT NULL';

    private static ?self $instance = null;

    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly ?Connection $connection = null,
        private readonly ?FormFactoryInterface $forms = null,
        private readonly ?ValidatorInterface $validator = null,
    ) {
        self::$instance = $this;
    }

    public static function service(): self
    {
        return self::$instance ??= new self(self::getSerializer());
    }

    private static function getSerializer(): SerializerInterface
    {
        $types = new PropertyInfoExtractor([], [new PhpDocExtractor(), new ReflectionExtractor()]);

        return new Serializer(
            [new ArrayDenormalizer(), new ObjectNormalizer(null, null, null, $types)],
            [new JsonEncoder()]
        );
    }

    public function modelFromClass(string $className): ?Model
    {
        $path = $this->daoDir($className) . '/Generated/' . $className . '.json';
        if (!is_file($path)) {
            return null;
        }

        $json = file_get_contents($path);
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return null;
        }

        return $this->unserialize($data, Model::class);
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
            $models[] = $this->unserialize($data, Model::class);
        }
        return $models;
    }

    public function unserialize(array $data, string $class): mixed
    {
        $json = (string) json_encode($data);

        $context = [];
        if ($class !== Model::class) {
            $context = [
                AbstractNormalizer::DEFAULT_CONSTRUCTOR_ARGUMENTS => [
                    $class => [
                        'connection' => $this->connection,
                    ],
                ],
            ];
        }

        return $this->serializer->deserialize($json, $class, 'json', $context);
    }

    /**
     * @param list<class-string> $ignores
     * @return list<array{path: string, message: string}>
     */
    public function validate(mixed $data, $class, array $ignores = []): array
    {
        $data = $this->unserialize($data, $class);
        $violations = $this->validator->validate($data);

        $errors = [];
        foreach ($violations as $violation) {
            $ignored = false;
            foreach ($ignores as $ignore) {
                if ($violation->getConstraint() instanceof NotBlank) {
                    $ignored = true;
                }
            }

            if ($ignored) {
                continue;
            }

            $errors[] = [
                'path' => $violation->getPropertyPath(),
                'message' => $violation->getMessage(),
            ];
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function formToSchema(FormInterface $form): array
    {
        $config = $form->getConfig();
        $schema = [
            'name' => $form->getName(),
            'type' => $config->getType()->getBlockPrefix(),
            'label' => $config->getOption('label'),
            'required' => $form->isRequired(),
            'multiple' => (bool) $config->getOption('multiple'),
            'disabled' => $form->isDisabled(),
        ];

        $attr = $config->getOption('attr');
        if (is_array($attr) && $attr) {
            $schema['attr'] = $attr;
        }

        $choices = $config->getOption('choices');
        if (is_array($choices)) {
            $schema['choices'] = [];
            foreach ($choices as $label => $value) {
                $schema['choices'][] = [
                    'label' => $label,
                    'value' => $value,
                ];
            }
        }

        if ('collection' === $schema['type']) {
            $schema['allow_add'] = (bool) $config->getOption('allow_add');
            $schema['allow_delete'] = (bool) $config->getOption('allow_delete');
            $prototype = $form->getConfig()->getAttribute('prototype');
            if ($prototype instanceof FormInterface) {
                $schema['entry'] = $this->formToSchema($prototype);
            }
        }

        if ('collection' !== $schema['type']) {
            $children = [];
            foreach ($form->all() as $child) {
                $children[$child->getName()] = $this->formToSchema($child);
            }
            if ($children) {
                $schema['fields'] = $children;
            }
        }

        return $schema;
    }

    public function syncTable(Model $model): void
    {
        $tableName = (new Slugify(['trim' => false]))->slugify($model->className, '_');
        $sql = new Sql($this->connection, $tableName);
        if (!$sql->exists()) {
            $sql->create();
        }
        $sql->sync($this->columnsFrom($model));
    }

    /**
     * Column map for the table, taken from the model just saved.
     * The generated ORM class is not loaded: opcache keeps the previously
     * compiled class for the rest of this request, so a model that already
     * has a class file would sync the old columns until the next save.
     *
     * @return array<string, string>
     */
    private function columnsFrom(Model $model): array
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
        clearstatcache(true, $ormFile);
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($ormFile, true);
        }
        file_put_contents(
            $generated . '/' . $className . '.json',
            $this->serializer->serialize($model, 'json', [
                JsonEncode::OPTIONS => JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            ]) . "\n"
        );
    }

    private function daoDir(string $className): string
    {
        return dirname(__DIR__) . '/Data/Dao/' . $className;
    }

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
}
