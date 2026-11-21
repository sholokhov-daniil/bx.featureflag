<?php

namespace Sholokhov\Featureflag\Factory;

use Bitrix\Main\ORM\Objectify\EntityObject;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;

interface FeatureFactoryInterface
{
    public function createFromEntity(EntityObject $entity): FeatureFlag;
}