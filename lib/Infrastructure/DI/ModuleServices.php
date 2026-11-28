<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\DI;

use Bitrix\Main\DI\Exception\CircularDependencyException;
use Bitrix\Main\DI\Exception\ServiceNotFoundException;
use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\ObjectNotFoundException;
use Sholokhov\Featureflag\Application\Port\TransactionManagerInterface;
use Sholokhov\Featureflag\Application\Port\UserOptionsRepositoryInterface;
use Sholokhov\Featureflag\Application\Port\FeatureContextProviderInterface;
use Sholokhov\Featureflag\Application\Port\ModulePermissionInterface;
use Sholokhov\Featureflag\Application\Services\TagService;
use Sholokhov\Featureflag\Application\Services\FeatureAccessStrategyValidator;
use Sholokhov\Featureflag\Application\Services\ViewOptionsService;
use Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\EvaluateFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\FindFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\GetFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\ListFeatureFlags;
use Sholokhov\Featureflag\Application\UseCase\SetFeatureFlagEnabled;
use Sholokhov\Featureflag\Application\UseCase\UpdateFeatureFlag;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Rule\FeatureRuleRegistryInterface;
use Sholokhov\Featureflag\Domain\Strategy\StrategyRegistryInterface as FeatureAccessStrategyRegistryInterface;
use Sholokhov\Featureflag\Infrastructure\DI\Factory\ActionFactory;
use Sholokhov\Featureflag\Presentation\Http\Query\StrategyCatalog;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyRegistryInterface;
use Sholokhov\Featureflag\Presentation\Compatibility\LegacyRuleRegistryAdapter;
use Sholokhov\Featureflag\Presentation\Compatibility\RuleRegistryInterface as LegacyRuleRegistryInterface;

/** Infrastructure access to the configured module services for framework entry points. */
final class ModuleServices
{
    public static function getActionFactory(): ActionFactory
    {
        return self::get('sholokhov.action.factory');
    }

    public static function getModulePermission(): ModulePermissionInterface
    {
        return self::get(ModulePermissionInterface::class);
    }

    public static function getFeatureFlagRepository(): FeatureFlagRepositoryInterface
    {
        return self::get(FeatureFlagRepositoryInterface::class);
    }

    /** @deprecated Use getFeatureFlagRepository(). */
    public static function getFeatureRepository(): FeatureFlagRepositoryInterface
    {
        return self::getFeatureFlagRepository();
    }

    public static function getTagRepository(): TagRepositoryInterface
    {
        return self::get(TagRepositoryInterface::class);
    }

    public static function getTransactionManager(): TransactionManagerInterface
    {
        return self::get(TransactionManagerInterface::class);
    }

    public static function getUserOptionsRepository(): UserOptionsRepositoryInterface
    {
        return self::get(UserOptionsRepositoryInterface::class);
    }

    public static function getFeatureContextProvider(): FeatureContextProviderInterface
    {
        return self::get(FeatureContextProviderInterface::class);
    }

    public static function getFeatureAccessStrategyRegistry(): FeatureAccessStrategyRegistryInterface
    {
        return self::get(FeatureAccessStrategyRegistryInterface::class);
    }

    public static function getFeatureAccessStrategyValidator(): FeatureAccessStrategyValidator
    {
        return self::get(FeatureAccessStrategyValidator::class);
    }

    public static function getRuleRegistry(): LegacyRuleRegistryInterface
    {
        return new LegacyRuleRegistryAdapter(self::get(FeatureRuleRegistryInterface::class));
    }

    public static function getStrategyRegistry(): StrategyRegistryInterface
    {
        return self::get(StrategyRegistryInterface::class);
    }

    public static function getCreateFeatureFlag(): CreateFeatureFlag
    {
        return self::get(CreateFeatureFlag::class);
    }

    public static function getUpdateFeatureFlag(): UpdateFeatureFlag
    {
        return self::get(UpdateFeatureFlag::class);
    }

    public static function getDeleteFeatureFlag(): DeleteFeatureFlag
    {
        return self::get(DeleteFeatureFlag::class);
    }

    public static function getSetFeatureFlagEnabled(): SetFeatureFlagEnabled
    {
        return self::get(SetFeatureFlagEnabled::class);
    }

    public static function getGetFeatureFlag(): GetFeatureFlag
    {
        return self::get(GetFeatureFlag::class);
    }

    public static function getFindFeatureFlag(): FindFeatureFlag
    {
        return self::get(FindFeatureFlag::class);
    }

    public static function getListFeatureFlags(): ListFeatureFlags
    {
        return self::get(ListFeatureFlags::class);
    }

    public static function getEvaluateFeatureFlag(): EvaluateFeatureFlag
    {
        return self::get(EvaluateFeatureFlag::class);
    }

    public static function getTagService(): TagService
    {
        return self::get(TagService::class);
    }

    public static function getStrategyCatalog(): StrategyCatalog
    {
        return self::get(StrategyCatalog::class);
    }

    public static function getViewOptionsService(): ViewOptionsService
    {
        return self::get(ViewOptionsService::class);
    }

    /**
     * @template T of object
     * @param class-string<T>|string $id
     * @return T
     * @throws CircularDependencyException
     * @throws ObjectNotFoundException
     * @throws ServiceNotFoundException
     */
    private static function get(string $id): object
    {
        return ServiceLocator::getInstance()->get($id);
    }
}
