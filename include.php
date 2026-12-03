<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;

Loc::loadMessages(__FILE__);

// Export the stable module API under its documented root namespace.
if (!class_exists(\Sholokhov\Featureflag\Feature::class, false)) {
    class_alias(
        \Sholokhov\Featureflag\Presentation\Facade\Feature::class,
        \Sholokhov\Featureflag\Feature::class,
    );
}

Extension::load('sholokhov.featureflag.api');
