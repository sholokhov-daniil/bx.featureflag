<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;

Loc::loadMessages(__FILE__);

require_once __DIR__ . '/lib/Presentation/Compatibility/LegacyClassLoader.php';
\Sholokhov\Featureflag\Presentation\Compatibility\LegacyClassLoader::register();

Extension::load('sholokhov.featureflag.api');
