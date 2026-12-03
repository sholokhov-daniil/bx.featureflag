<?php

declare(strict_types=1);

use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;

const NOT_CHECK_PERMISSIONS = true;
const NO_AGENT_CHECK = true;

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 5);

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

if (!Loader::includeModule('sholokhov.featureflag')) {
    throw new LoaderException('Module sholokhov.featureflag not install');
}
