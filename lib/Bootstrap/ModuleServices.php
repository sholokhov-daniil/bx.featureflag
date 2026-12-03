<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Bootstrap;

use Bitrix\Main\DI\Exception\CircularDependencyException;
use Bitrix\Main\DI\Exception\ServiceNotFoundException;
use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\ObjectNotFoundException;

/** Application composition root access to the Bitrix service container. */
final class ModuleServices
{
    /**
     * @template T of object
     * @param class-string<T>|string $id
     * @return T
     * @throws CircularDependencyException
     * @throws ObjectNotFoundException
     * @throws ServiceNotFoundException
     */
    public static function get(string $id): object
    {
        return ServiceLocator::getInstance()->get($id);
    }
}
