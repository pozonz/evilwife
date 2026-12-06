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
    public const FIELD_COLUMN = 'text COLLATE utf8mb4_unicode_ci DEFAULT NULL';

    private static ?self $instance = null;

    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly ?Connection $connection = null,
        private readonly ?FormFactoryInterface $forms = null,
        private readonly ?ValidatorInterface $validator = null,
    ) {
        self::$instance = $this;
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self(self::getSerializer());
    }

    public function serializer(): SerializerInterface
    {
        return $this->serializer;
    }

    private static function getSerializer(): SerializerInterface
    {
        $types = new PropertyInfoExtractor([], [new PhpDocExtractor(), new ReflectionExtractor()]);

        return new Serializer(
            [new ArrayDenormalizer(), new ObjectNormalizer(null, null, null, $types)],
            [new JsonEncoder()]
        );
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
     * Convert a form to a schema
     * @param FormInterface $form
     * @return array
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

    /**
     * Sync the table with the model
     * @param Model $model
     * @return void
     */
    public function syncTable(Model $model): void
    {
        $tableName = (new Slugify(['trim' => false]))->slugify($model->className, '_');
        $sql = new Sql($this->connection, $tableName);
        if (!$sql->exists()) {
            $sql->create();
        }
        $sql->sync($this->columnsFromModel($model));
    }

    /**
     * @param Model $model
     * @return array<string, string>
     */
    public function columnsFromModel(Model $model): array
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
}
