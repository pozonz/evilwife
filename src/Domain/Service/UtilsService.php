<?php

namespace Pozo\EvilWife\Domain\Service;

class UtilsService
{
    /**
     * @param $className
     * @return string|null
     */
    static public function getFullClassFromName($className)
    {
        $fullClassNames = [
            "\\App\\Domain\\Data\\Dao\\{$className}\\{$className}",
            "\\Pozo\\EvilWife\\Domain\\Data\\Dao\\{$className}\\{$className}",
        ];
        foreach ($fullClassNames as $fullClassName) {
            if (class_exists($fullClassName)) {
                return $fullClassName;
            }
        }
        return null;
    }

}