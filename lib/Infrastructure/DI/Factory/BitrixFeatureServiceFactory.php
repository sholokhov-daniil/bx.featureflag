<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\DI\Factory;

use Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\EvaluateFeatureFlag;
use Sholokhov\Featureflag\Bootstrap\ModuleServices;
use Sholokhov\Featureflag\Presentation\Facade\FeatureServiceFactoryInterface;
use Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagFactory;

/** Предоставляет зависимости фасада из контейнера Битрикса. */
final class BitrixFeatureServiceFactory implements FeatureServiceFactoryInterface
{
    /** @inheritDoc */
    public function getEvaluator(): EvaluateFeatureFlag
    {
        return ModuleServices::get(EvaluateFeatureFlag::class);
    }

    /** @inheritDoc */
    public function getInputFactory(): FeatureFlagFactory
    {
        return ModuleServices::get(FeatureFlagFactory::class);
    }

    /** @inheritDoc */
    public function getCreator(): CreateFeatureFlag
    {
        return ModuleServices::get(CreateFeatureFlag::class);
    }

    /** @inheritDoc */
    public function getDeleter(): DeleteFeatureFlag
    {
        return ModuleServices::get(DeleteFeatureFlag::class);
    }
}
