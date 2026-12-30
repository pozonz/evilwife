<?php

namespace Pozo\EvilWife\Domain\Model\Dto;

use Pozo\EvilWife\Domain\Model\Form\Constraints\ContraintUnqiue;
use Symfony\Component\Validator\Constraints as Assert;

class CmsSection
{
    #[Assert\NotBlank]
    #[Assert\Regex(
        pattern: '/^[a-z0-9-]+$/',
        message: 'ID must be lowercase letters, numbers, or hyphens.',
    )]
    public string $id = '';

    #[Assert\NotBlank(message: 'Title is required.')]
    #[ContraintUnqiue(message: 'Title must be unique.')]
    public string $title = '';

    public ?string $icon = null;
}