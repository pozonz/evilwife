<?php

namespace Pozo\EvilWife\Domain\Model\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ContentBlocksType extends AbstractType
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
        return 'content_blocks';
    }
}
