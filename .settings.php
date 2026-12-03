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
use Sholokhov\Featureflag\Infrastructure\DI\Factory\FeatureServiceFactory;
use Sholokhov\Featureflag\Infrastructure\Persistence\FeatureFlagMapper;
use Sholokhov\Featureflag\Infrastructure\Persistence\TagMapper;
use Sholokhov\Featureflag\Infrastructure\Query\FeatureFlagQueryBuilder;
use Sholokhov\Featureflag\Infrastructure\Query\TagQueryBuilder;
use Sholokhov\Featureflag\Infrastructure\Repository\BitrixUserOptionsRepository;
use Sholokhov\Featureflag\Domain\Repository\UserRepositoryInterface;
use Sholokhov\Featureflag\Infrastructure\Repository\FeatureFlagRepository;
use Sholokhov\Featureflag\Infrastructure\Repository\TagRepository;
use Sholokhov\Featureflag\Infrastructure\Repository\UserRepository;
use Sholokhov\Featureflag\Infrastructure\Transaction\BitrixTransactionManager;
use Sholokhov\Featureflag\Infrastructure\Authorization\BitrixModulePermission;
use Sholokhov\Featureflag\Presentation\Http\Query\StrategyCatalog;
use Sholokhov\Featureflag\Presentation\Http\Query\FeatureFlagPresenter;
use Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagInputMapper;
use Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagFactory;
use Sholokhov\Featureflag\Presentation\Facade\FeatureInterface;
use Sholokhov\Featureflag\Presentation\Port\FeatureServiceFactoryInterface;
use Sholokhov\Featureflag\Presentation\Facade\Feature;
use Sholokhov\Featureflag\Presentation\Facade\Tag;
use Sholokhov\Featureflag\Presentation\Facade\TagInterface;
use Sholokhov\Featureflag\Presentation\Validation\StrategyConfigurationValidator;
use Sholokhov\Featureflag\Infrastructure\Registry\InMemoryFeatureRuleRegistry;
use Sholokhov\Featureflag\Infrastructure\Registry\InMemoryFeatureAccessStrategyRegistry;
use Sholokhov\Featureflag\Bootstrap\ModuleServices;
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
            UserRepositoryInterface::class => [
                'className' => UserRepository::class,
            ],
            CreateFeatureFlag::class => [
                'constructor' => static fn() => new CreateFeatureFlag(
                    repository: ModuleServices::get(FeatureFlagRepositoryInterface::class),
                    tags: ModuleServices::get(TagRepositoryInterface::class),
                    strategyValidator: ModuleServices::get(FeatureAccessStrategyValidator::class),
                ),
            ],
            UpdateFeatureFlag::class => [
                'constructor' => static fn() => new UpdateFeatureFlag(
                    repository: ModuleServices::get(FeatureFlagRepositoryInterface::class),
                    tags: ModuleServices::get(TagRepositoryInterface::class),
                    strategyValidator: ModuleServices::get(FeatureAccessStrategyValidator::class),
                ),
            ],
            DeleteFeatureFlag::class => [
                'constructor' => static fn() => new DeleteFeatureFlag(
                    repository: ModuleServices::get(FeatureFlagRepositoryInterface::class),
                ),
            ],
            SetFeatureFlagEnabled::class => [
                'constructor' => static fn() => new SetFeatureFlagEnabled(
                    repository: ModuleServices::get(FeatureFlagRepositoryInterface::class),
                ),
            ],
            FindFeatureFlag::class => [
                'constructor' => static fn() => new FindFeatureFlag(
                    repository: ModuleServices::get(FeatureFlagRepositoryInterface::class),
                ),
            ],
            ListFeatureFlags::class => [
                'constructor' => static fn() => new ListFeatureFlags(
                    repository: ModuleServices::get(FeatureFlagRepositoryInterface::class),
                ),
            ],
            EvaluateFeatureFlag::class => [
                'constructor' => static fn() => new EvaluateFeatureFlag(
                    features: ModuleServices::get(FeatureFlagRepositoryInterface::class),
                    rules: ModuleServices::get(FeatureRuleRegistryInterface::class),
                    strategies: ModuleServices::get(FeatureAccessStrategyRegistryInterface::class),
                    contextProvider: ModuleServices::get(FeatureContextProviderInterface::class),
                ),
            ],
            TagService::class => [
                'constructor' => static fn() => new TagService(
                    tagRepository: ModuleServices::get(TagRepositoryInterface::class),
                    featureFlagRepository: ModuleServices::get(FeatureFlagRepositoryInterface::class),
                    transactionManager: ModuleServices::get(TransactionManagerInterface::class),
                ),
            ],
            TagInterface::class => [
                'constructor' => static fn() => new Tag(
                    service: ModuleServices::get(TagService::class),
                ),
            ],
            FeatureAccessStrategyValidator::class => [
                'constructor' => static fn() => new FeatureAccessStrategyValidator(
                    registry: ModuleServices::get(FeatureAccessStrategyRegistryInterface::class),
                ),
            ],
            StrategyCatalog::class => [
                'constructor' => static fn() => new StrategyCatalog(
                    registry: ModuleServices::get(StrategyRegistryInterface::class),
                ),
            ],
            FeatureFlagPresenter::class => [
                'constructor' => static fn() => new FeatureFlagPresenter(
                    tags: ModuleServices::get(TagRepositoryInterface::class),
                    users: ModuleServices::get(UserRepositoryInterface::class),
                ),
            ],
            StrategyConfigurationValidator::class => [
                'constructor' => static fn() => new StrategyConfigurationValidator(
                    registry: ModuleServices::get(StrategyRegistryInterface::class),
                ),
            ],
            FeatureFlagInputMapper::class => [
                'className' => FeatureFlagInputMapper::class,
            ],
            FeatureFlagFactory::class => [
                'constructor' => static fn() => new FeatureFlagFactory(
                    validator: ModuleServices::get(StrategyConfigurationValidator::class),
                    mapper: ModuleServices::get(FeatureFlagInputMapper::class),
                ),
            ],
            FeatureServiceFactoryInterface::class => [
                'className' => FeatureServiceFactory::class,
            ],
            FeatureInterface::class => [
                'constructor' => static fn() => new Feature(
                    factory: ModuleServices::get(FeatureServiceFactoryInterface::class),
                ),
            ],
            ViewOptionsService::class => [
                'constructor' => static fn() => new ViewOptionsService(
                    options: ModuleServices::get(UserOptionsRepositoryInterface::class),
                ),
            ],
            'sholokhov.action.factory' => [
                'className' => ActionFactory::class,
            ],
            ActionFactory::FEATURE_TOGGLE_SERVICE_ID => [
                'constructor' => static fn() => new SetFeatureFlagEnabled(
                    repository: ModuleServices::get(FeatureFlagRepositoryInterface::class),
                ),
            ],
            ActionFactory::FEATURE_DELETE_SERVICE_ID => [
                'constructor' => static fn() => new DeleteFeatureFlag(
                    repository: ModuleServices::get(FeatureFlagRepositoryInterface::class),
                ),
            ],
            ModulePermissionInterface::class => [
                'className' => BitrixModulePermission::class,
            ],
        ],
    ],
];
