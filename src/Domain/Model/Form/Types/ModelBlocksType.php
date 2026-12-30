<?php

namespace Pozo\EvilWife\Domain\Model\Form\Types;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ModelBlocksType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'compound' => false,
            'blocks' => [],
        ]);
        $resolver->setAllowedTypes('blocks', 'array');
    }

    public function getBlockPrefix(): string
    {
        return 'model_blocks';
    }
}
