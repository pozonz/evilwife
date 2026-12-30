<?php

namespace Pozo\EvilWife\Domain\Model\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class ModelBlockField
{
    public const WIDGETS = [
        'Asset files picker',
        'Asset picker',
        'Checkbox',
        'Choice',
        'Choice multi',
        'Choice sortable',
        'Choice tree',
        'Choice tree multi',
        'Date & time picker',
        'Date picker',
        'Multiple key value pair',
        'Placeholder',
        'Text',
        'Textarea',
        'Time picker',
        'Wysiwyg',
    ];

    #[Assert\NotBlank]
    #[Assert\Choice(choices: self::WIDGETS)]
    public ?string $widget = 'Text';

    #[Assert\NotBlank(message: 'Title is required.')]
    public string $title = '';

    #[Assert\NotBlank(message: 'ID is required.')]
    #[Assert\Regex(
        pattern: '/^[a-z][A-Za-z0-9]*$/',
        message: 'ID must be camelCase, e.g. categories.',
    )]
    public string $id = '';

    #[Assert\When(
        expression: 'this.widget matches "/^Choice/"',
        constraints: [new Assert\NotBlank(message: 'Choice widgets need a source query.')],
    )]
    public ?string $sqlQuery = null;
}
