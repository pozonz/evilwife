<?php

namespace Pozo\EvilWife\Domain\Model\Dto;

use Pozo\EvilWife\Domain\Model\Form\Constraints\ContraintUnqiue;
use Symfony\Component\Validator\Constraints as Assert;

class ModelBlock
{
    public const DATA_TYPES = [
        'Customised',
        'System',
    ];

    public const TAGS = [
        'Page',
    ];

    #[Assert\NotBlank]
    #[Assert\Uuid]
    public string $id = '';

    #[Assert\NotBlank(message: 'Title is required.')]
    #[ContraintUnqiue(message: 'Title must be unique.')]
    public string $title = '';

    #[Assert\NotBlank]
    #[Assert\Choice(choices: self::DATA_TYPES)]
    public string $dataType = 'Customised';

    #[Assert\NotBlank(message: 'File name is required.')]
    #[Assert\Regex(
        pattern: '/^block-[a-z0-9]+(?:-[a-z0-9]+)*\.twig$/',
        message: 'File name must look like block-chosen-categories.twig.',
    )]
    #[ContraintUnqiue(message: 'File name must be unique.')]
    public string $fileName = '';

    /** @var list<string> */
    #[Assert\All([new Assert\Choice(choices: self::TAGS)])]
    public array $tags = [];

    /** @var list<ModelBlockField> */
    #[Assert\Valid]
    public array $items = [];
}
