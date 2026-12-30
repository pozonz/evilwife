<?php

namespace Pozo\EvilWife\Domain\Model\Form;

use Pozo\EvilWife\Domain\Model\Dto\ModelBlockField;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ModelBlockFieldForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $widgets = array_combine(ModelBlockField::WIDGETS, ModelBlockField::WIDGETS);

        $builder
            ->add('widget', ChoiceType::class, [
                'label' => 'Widget',
                'required' => false,
                'placeholder' => '',
                'choices' => $widgets,
                'attr' => ['class' => 'form-select widget-select'],
            ])
            ->add('title', TextType::class, [
                'label' => 'Title',
                'empty_data' => '',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('id', TextType::class, [
                'label' => 'ID',
                'empty_data' => '',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('sqlQuery', TextareaType::class, [
                'label' => false,
                'required' => false,
                'attr' => [
                    'class' => 'form-control field-choice-source',
                    'rows' => 3,
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => ModelBlockField::class,
            'validation_groups' => false,
        ]);
    }
}
