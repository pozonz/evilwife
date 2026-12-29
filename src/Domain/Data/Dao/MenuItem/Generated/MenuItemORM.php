<?php

namespace Pozo\EvilWife\Domain\Data\Dao\MenuItem\Generated;

use Pozo\EvilWife\Domain\Repository\Dao;
use Pozo\EvilWife\Domain\Model\Form\Constraints\ContraintUnqiue;
use Symfony\Component\Validator\Constraints as Assert;

class MenuItemORM extends Dao
{
    /**
     * #pz text COLLATE utf8mb4_unicode_ci DEFAULT NULL
     */
    #[Assert\NotBlank]
    #[ContraintUnqiue]
    public $title;

    /**
     * #pz text COLLATE utf8mb4_unicode_ci DEFAULT NULL
     */
    public $icon;

}
