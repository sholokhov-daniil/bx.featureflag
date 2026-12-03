<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;

Loc::loadMessages(__FILE__);

// Public names are exports; their implementations remain in the owning layers.
class_alias(
    \Sholokhov\Featureflag\Presentation\Facade\FeatureInterface::class,
    \Sholokhov\Featureflag\FeatureInterface::class,
);
class_alias(
    \Sholokhov\Featureflag\Infrastructure\DI\Factory\FeatureFactory::class,
    \Sholokhov\Featureflag\FeatureFactory::class,
);

Extension::load('sholokhov.featureflag.api');
