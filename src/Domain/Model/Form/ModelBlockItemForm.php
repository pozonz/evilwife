<?php

namespace Pozo\EvilWife\Domain\Model\Form;

use Pozo\EvilWife\Domain\Model\Dto\ModelBlockItem;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ModelBlockItemForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $widgets = array_combine(ModelBlockItem::WIDGETS, ModelBlockItem::WIDGETS);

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
            'data_class' => ModelBlockItem::class,
            'validation_groups' => false,
        ]);
    }
}
