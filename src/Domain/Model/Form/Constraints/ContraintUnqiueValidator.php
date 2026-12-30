<?php

namespace Pozo\EvilWife\Domain\Model\Form\Constraints;

use Pozo\EvilWife\Domain\Service\UtilsService;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Pozo\EvilWife\Domain\Model\Dto\CmsSection;
use Pozo\EvilWife\Domain\Model\Dto\Model;
use Pozo\EvilWife\Domain\Model\Dto\ModelBlock;
use Pozo\EvilWife\Domain\Repository\Dao;

class ContraintUnqiueValidator extends ConstraintValidator
{
    /**
     * Validate the value
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $object = $this->context->getObject();
        if ($object instanceof Model) {
            $this->validateModel($value, $constraint);
        } elseif ($object instanceof ModelBlock) {
            $this->validateModelBlock($value, $constraint);
        } elseif ($object instanceof CmsSection) {
            $this->validateCmsSection($value, $constraint);
        } elseif ($object instanceof Dao) {
            $this->validateDAO($value, $constraint);
        }
    }

    /**
     * Validate the model
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validateModel(mixed $value, Constraint $constraint): void
    {
        $property = (string) $this->context->getPropertyName();
        foreach (UtilsService::getModels() as $model) {

            if ((string) $model->{$property} === (string) $value && (string) $model->id !== (string) $this->context->getObject()->id) {
                $this->context->buildViolation($constraint->message)->addViolation();
            }
        }
    }

    /**
     * Validate the model block
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validateModelBlock(mixed $value, Constraint $constraint): void
    {
        $property = (string) $this->context->getPropertyName();
        $object = $this->context->getObject();
        foreach (UtilsService::getModelBlocks() as $block) {
            if ((string) $block->{$property} === (string) $value && (string) $block->id !== (string) $object->id) {
                $this->context->buildViolation($constraint->message)->addViolation();
            }
        }
    }

    public function validateCmsSection(mixed $value, Constraint $constraint): void
    {
        $property = (string) $this->context->getPropertyName();
        $object = $this->context->getObject();
        foreach (UtilsService::getStoredCmsSections() as $item) {
            if ((string) $item->{$property} === (string) $value && (string) $item->id !== (string) $object->id) {
                $this->context->buildViolation($constraint->message)->addViolation();
            }
        }
    }

    /**
     * Validate the DAO
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validateDAO(mixed $value, Constraint $constraint): void
    {
        $property = (string) $this->context->getPropertyName();
        $object = $this->context->getObject();
        $class = $object::class;
        $whereSql = "m.{$property} = ?";
        $params = [$value];
        if ($object->id) {
            $whereSql .= ' AND m.id != ?';
            $params[] = $object->id;
        }
        $dao = $class::data($object->_connection, [
            'whereSql' => $whereSql,
            'params' => $params,
            'limit' => 1,
            'oneOrNull' => 1,
        ]);
        if ($dao) {
            $this->context->buildViolation($constraint->message)->addViolation();
        }
    }
}
