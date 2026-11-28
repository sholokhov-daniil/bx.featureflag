<?php

use Sholokhov\Featureflag\Application\Port\TransactionManagerInterface;
use Sholokhov\Featureflag\Application\Port\FeatureContextProviderInterface;
use Sholokhov\Featureflag\Application\Port\UserOptionsRepositoryInterface;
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
use Sholokhov\Featureflag\Domain\Strategy\Access\IpListAccessStrategy;
use Sholokhov\Featureflag\Domain\Strategy\Access\IpRangeAccessStrategy;
use Sholokhov\Featureflag\Domain\Strategy\Access\SiteIdAccessStrategy;
use Sholokhov\Featureflag\Domain\Strategy\Access\UserGroupAccessStrategy;
use Sholokhov\Featureflag\Domain\Strategy\Access\UserIdAccessStrategy;
use Sholokhov\Featureflag\Infrastructure\Context\BitrixFeatureContextProvider;
use Sholokhov\Featureflag\Infrastructure\DI\Factory\ActionFactory;
use Sholokhov\Featureflag\Infrastructure\Persistence\FeatureFlagMapper;
use Sholokhov\Featureflag\Infrastructure\Persistence\TagMapper;
use Sholokhov\Featureflag\Infrastructure\Query\FeatureFlagQueryBuilder;
use Sholokhov\Featureflag\Infrastructure\Query\TagQueryBuilder;
use Sholokhov\Featureflag\Infrastructure\Repository\BitrixUserOptionsRepository;
use Sholokhov\Featureflag\Infrastructure\Repository\FeatureFlagRepository;
use Sholokhov\Featureflag\Infrastructure\Repository\TagRepository;
use Sholokhov\Featureflag\Infrastructure\Transaction\BitrixTransactionManager;
use Sholokhov\Featureflag\Infrastructure\Authorization\BitrixModulePermission;
use Sholokhov\Featureflag\Presentation\Http\Query\StrategyCatalog;
use Sholokhov\Featureflag\Infrastructure\Registry\InMemoryFeatureRuleRegistry;
use Sholokhov\Featureflag\Infrastructure\Registry\InMemoryFeatureAccessStrategyRegistry;
use Sholokhov\Featureflag\Infrastructure\DI\ModuleServices;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn\IpListStrategy;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn\IpRangeStrategy;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn\SiteIdStrategy;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn\UserGroupStrategy;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn\UserIdStrategy;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyRegistry;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyRegistryInterface;

return [
    'controllers' => [
        'value' => [
            'defaultNamespace' => '\\Sholokhov\\Featureflag\\Presentation\\Http\\Controller',
        ],
        'readonly' => true,
    ],
    'ui.entity-selector' => [
        'value' => [
            'entities' => [
                [
                    'entityId' => 'sholokhov.featureflag.user',
                    'provider' => [
                        'moduleId' => 'sholokhov.featureflag',
                        'className' => \Sholokhov\Featureflag\Presentation\Admin\EntitySelector\Provider\UserProvider::class,
                    ],
                ],
                [
                    'entityId' => 'sholokhov.featureflag.user.group',
                    'provider' => [
                        'moduleId' => 'sholokhov.featureflag',
                        'className' => \Sholokhov\Featureflag\Presentation\Admin\EntitySelector\Provider\UserGroupProvider::class,
                    ],
                ],
            ],
        ],
    ],
    'services' => [
        'value' => [
            FeatureFlagRepositoryInterface::class => [
                'constructor' => static fn() => new FeatureFlagRepository(
                    mapper: new FeatureFlagMapper(),
                    dataManager: \Sholokhov\Featureflag\Infrastructure\Persistence\Orm\FeatureTable::class,
                    queryBuilder: new FeatureFlagQueryBuilder(
                        dataManager: \Sholokhov\Featureflag\Infrastructure\Persistence\Orm\FeatureTable::class,
                    ),
                ),
            ],
            TagRepositoryInterface::class => [
                'constructor' => static fn() => new TagRepository(
                    dataManager: \Sholokhov\Featureflag\Infrastructure\Persistence\Orm\FeatureTagTable::class,
                    queryBuilder: new TagQueryBuilder(
                        dataManager: \Sholokhov\Featureflag\Infrastructure\Persistence\Orm\FeatureTagTable::class,
                    ),
                    mapper: new TagMapper(),
                ),
            ],
            FeatureRuleRegistryInterface::class => [
                'className' => InMemoryFeatureRuleRegistry::class,
            ],
            FeatureAccessStrategyRegistryInterface::class => [
                'constructor' => static fn() => (new InMemoryFeatureAccessStrategyRegistry())
                    ->register(new IpListAccessStrategy())
                    ->register(new IpRangeAccessStrategy())
                    ->register(new UserIdAccessStrategy())
                    ->register(new UserGroupAccessStrategy())
                    ->register(new SiteIdAccessStrategy()),
            ],
            StrategyRegistryInterface::class => [
                'constructor' => static fn() => (new StrategyRegistry())
                    ->register(new IpListStrategy())
                    ->register(new IpRangeStrategy())
                    ->register(new UserIdStrategy())
                    ->register(new UserGroupStrategy())
                    ->register(new SiteIdStrategy()),
            ],
            TransactionManagerInterface::class => [
                'className' => BitrixTransactionManager::class,
            ],
            FeatureContextProviderInterface::class => [
                'className' => BitrixFeatureContextProvider::class,
            ],
            UserOptionsRepositoryInterface::class => [
                'className' => BitrixUserOptionsRepository::class,
            ],
            CreateFeatureFlag::class => [
                'constructor' => static fn() => new CreateFeatureFlag(
                    repository: ModuleServices::getFeatureFlagRepository(),
                    tags: ModuleServices::getTagRepository(),
                    strategyValidator: ModuleServices::getFeatureAccessStrategyValidator(),
                ),
            ],
            UpdateFeatureFlag::class => [
                'constructor' => static fn() => new UpdateFeatureFlag(
                    repository: ModuleServices::getFeatureFlagRepository(),
                    tags: ModuleServices::getTagRepository(),
                    strategyValidator: ModuleServices::getFeatureAccessStrategyValidator(),
                ),
            ],
            DeleteFeatureFlag::class => [
                'constructor' => static fn() => new DeleteFeatureFlag(
                    repository: ModuleServices::getFeatureFlagRepository(),
                ),
            ],
            SetFeatureFlagEnabled::class => [
                'constructor' => static fn() => new SetFeatureFlagEnabled(
                    repository: ModuleServices::getFeatureFlagRepository(),
                ),
            ],
            GetFeatureFlag::class => [
                'constructor' => static fn() => new GetFeatureFlag(
                    repository: ModuleServices::getFeatureFlagRepository(),
                ),
            ],
            FindFeatureFlag::class => [
                'constructor' => static fn() => new FindFeatureFlag(
                    repository: ModuleServices::getFeatureFlagRepository(),
                ),
            ],
            ListFeatureFlags::class => [
                'constructor' => static fn() => new ListFeatureFlags(
                    repository: ModuleServices::getFeatureFlagRepository(),
                ),
            ],
            EvaluateFeatureFlag::class => [
                'constructor' => static fn() => new EvaluateFeatureFlag(
                    features: ModuleServices::getFeatureFlagRepository(),
                    rules: ModuleServices::getRuleRegistry(),
                    strategies: ModuleServices::getFeatureAccessStrategyRegistry(),
                    contextProvider: ModuleServices::getFeatureContextProvider(),
                ),
            ],
            TagService::class => [
                'constructor' => static fn() => new TagService(
                    tagRepository: ModuleServices::getTagRepository(),
                    featureFlagRepository: ModuleServices::getFeatureFlagRepository(),
                    transactionManager: ModuleServices::getTransactionManager(),
                ),
            ],
            FeatureAccessStrategyValidator::class => [
                'constructor' => static fn() => new FeatureAccessStrategyValidator(
                    registry: ModuleServices::getFeatureAccessStrategyRegistry(),
                ),
            ],
            StrategyCatalog::class => [
                'constructor' => static fn() => new StrategyCatalog(
                    registry: ModuleServices::getStrategyRegistry(),
                ),
            ],
            ViewOptionsService::class => [
                'constructor' => static fn() => new ViewOptionsService(
                    options: ModuleServices::getUserOptionsRepository(),
                ),
            ],
            'sholokhov.action.factory' => [
                'className' => ActionFactory::class,
            ],
            ActionFactory::FEATURE_TOGGLE_SERVICE_ID => [
                'constructor' => static fn() => new SetFeatureFlagEnabled(
                    repository: ModuleServices::getFeatureFlagRepository(),
                ),
            ],
            ActionFactory::FEATURE_DELETE_SERVICE_ID => [
                'constructor' => static fn() => new DeleteFeatureFlag(
                    repository: ModuleServices::getFeatureFlagRepository(),
                ),
            ],
            ModulePermissionInterface::class => [
                'className' => BitrixModulePermission::class,
            ],
        ],
    ],
];
