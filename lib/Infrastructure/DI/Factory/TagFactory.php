<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\DI\Factory;

use Sholokhov\Featureflag\Bootstrap\ModuleServices;
use Sholokhov\Featureflag\Presentation\Facade\TagInterface;

/** Точка входа в публичный PHP API тегов после подключения модуля. */
final class TagFactory
{
    public static function get(): TagInterface
    {
        return ModuleServices::get(TagInterface::class);
    }
}
