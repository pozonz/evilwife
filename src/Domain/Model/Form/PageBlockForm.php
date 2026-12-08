<?php

namespace Pozo\EvilWife\Domain\Model\Form;

use Pozo\EvilWife\Domain\Model\Dto\PageBlock;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PageBlockForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $dataTypes = array_combine(PageBlock::DATA_TYPES, PageBlock::DATA_TYPES);
        $tags = array_combine(PageBlock::TAGS, PageBlock::TAGS);

        $builder
            ->add('title', TextType::class, [
                'label' => 'Title',
                'empty_data' => '',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('dataType', ChoiceType::class, [
                'label' => 'Data type',
                'choices' => $dataTypes,
                'attr' => ['class' => 'form-select'],
            ])
            ->add('fileName', TextType::class, [
                'label' => 'File name',
                'disabled' => true,
                'empty_data' => '',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('tags', ChoiceType::class, [
                'label' => 'Tags',
                'choices' => $tags,
                'multiple' => true,
                'required' => false,
                'attr' => ['class' => 'form-select'],
            ])
            ->add('items', CollectionType::class, [
                'label' => 'Items',
                'entry_type' => PageBlockItemForm::class,
                'entry_options' => ['label' => false],
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'prototype' => true,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => PageBlock::class,
            'validation_groups' => false,
        ]);
    }
}
