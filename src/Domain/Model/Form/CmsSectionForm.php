<?php

namespace Pozo\EvilWife\Domain\Model\Form;

use Pozo\EvilWife\Domain\Model\Dto\CmsSection;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CmsSectionForm extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Title',
                'empty_data' => '',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('icon', TextType::class, [
                'label' => 'Icon',
                'required' => false,
                'empty_data' => '',
                'attr' => ['class' => 'form-control'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CmsSection::class,
            'validation_groups' => false,
        ]);
    }
}