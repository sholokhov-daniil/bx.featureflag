<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\DI\Factory;

use Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\SetFeatureFlagEnabled;

use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\ObjectNotFoundException;
use Bitrix\Main\DI\Exception\CircularDependencyException;
use Bitrix\Main\DI\Exception\ServiceNotFoundException;

final class ActionFactory
{
    /**
     * ID сервиса изменения активности фичи-флага
     */
    public const string FEATURE_TOGGLE_SERVICE_ID = 'sholokhov.featureflag.action.feature.toggle';

    /**
     * ID сервиса удаления фича-флага
     */
    public const string FEATURE_DELETE_SERVICE_ID = 'sholokhov.featureflag.action.feature.delete';

    /**
     * Создает действие управления активности фичи
     *
     * @return SetFeatureFlagEnabled
     * @throws CircularDependencyException
     * @throws ServiceNotFoundException
     * @throws ObjectNotFoundException
     */
    public function createFeatureToggle(): SetFeatureFlagEnabled
    {
        return ServiceLocator::getInstance()->get(self::FEATURE_TOGGLE_SERVICE_ID);
    }

    /**
     * Создает действие удаления фичи
     *
     * @return DeleteFeatureFlag
     * @throws CircularDependencyException
     * @throws ObjectNotFoundException
     * @throws ServiceNotFoundException
     */
    public function createFeatureDelete(): DeleteFeatureFlag
    {
        return ServiceLocator::getInstance()->get(self::FEATURE_DELETE_SERVICE_ID);
    }
}