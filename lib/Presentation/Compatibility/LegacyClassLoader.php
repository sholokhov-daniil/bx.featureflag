<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Compatibility;

/**
 * Keeps the module's pre-DDD class names working while their implementations
 * live exclusively in the explicit architecture layers.
 */
final class LegacyClassLoader
{
    private static bool $registered = false;

    private const PREFIX_ALIASES = [
        'Sholokhov\\Featureflag\\Http\\' => 'Sholokhov\\Featureflag\\Presentation\\Http\\',
        'Sholokhov\\Featureflag\\Field\\' => 'Sholokhov\\Featureflag\\Presentation\\Admin\\Form\\Field\\',
        'Sholokhov\\Featureflag\\Provider\\EntitySelector\\' => 'Sholokhov\\Featureflag\\Presentation\\Admin\\EntitySelector\\Provider\\',
        'Sholokhov\\Featureflag\\Rules\\' => 'Sholokhov\\Featureflag\\Domain\\Rule\\',
        'Sholokhov\\Featureflag\\Strategies\\' => 'Sholokhov\\Featureflag\\Presentation\\Admin\\Strategy\\BuiltIn\\',
        'Sholokhov\\Featureflag\\Strategy\\' => 'Sholokhov\\Featureflag\\Presentation\\Admin\\Strategy\\',
        'Sholokhov\\Featureflag\\ORM\\' => 'Sholokhov\\Featureflag\\Infrastructure\\Persistence\\Orm\\',
    ];

    private const CLASS_ALIASES = [
        'Sholokhov\\Featureflag\\Feature' => 'Sholokhov\\Featureflag\\Presentation\\Compatibility\\Feature',
        'Sholokhov\\Featureflag\\FeatureFlag' => 'Sholokhov\\Featureflag\\Presentation\\Compatibility\\FeatureFlag',
        'Sholokhov\\Featureflag\\ServiceProvider' => 'Sholokhov\\Featureflag\\Infrastructure\\DI\\ModuleServices',
        'Sholokhov\\Featureflag\\RuleInterface' => 'Sholokhov\\Featureflag\\Domain\\Rule\\FeatureRuleInterface',
        'Sholokhov\\Featureflag\\Strategy\\StoredStrategyRule' => 'Sholokhov\\Featureflag\\Domain\\Rule\\StoredStrategyRule',
        'Sholokhov\\Featureflag\\DTO\\FeatureFlagPayload' => 'Sholokhov\\Featureflag\\Presentation\\Http\\Compatibility\\FeatureFlagPayload',
        'Sholokhov\\Featureflag\\Decoder\\StrategyDecoder' => 'Sholokhov\\Featureflag\\Infrastructure\\Persistence\\Decoder\\StrategyDecoder',
        'Sholokhov\\Featureflag\\Permission\\PermissionInterface' => 'Sholokhov\\Featureflag\\Application\\Port\\ModulePermissionInterface',
        'Sholokhov\\Featureflag\\Permission\\ModulePermission' => 'Sholokhov\\Featureflag\\Infrastructure\\Authorization\\BitrixModulePermission',
        'Sholokhov\\Featureflag\\Repository\\RuleRegistryInterface' => 'Sholokhov\\Featureflag\\Presentation\\Compatibility\\RuleRegistryInterface',
        'Sholokhov\\Featureflag\\Validator\\FlagValidator' => 'Sholokhov\\Featureflag\\Presentation\\Http\\Compatibility\\FlagValidator',
        'Sholokhov\\Featureflag\\Validator\\StrategyValidator' => 'Sholokhov\\Featureflag\\Presentation\\Http\\Compatibility\\StrategyValidator',
    ];

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        spl_autoload_register(self::load(...), true, true);
        self::$registered = true;
    }

    public static function load(string $className): void
    {
        if (class_exists($className, false) || interface_exists($className, false) || trait_exists($className, false)) {
            return;
        }

        $target = self::CLASS_ALIASES[$className] ?? self::resolvePrefixedAlias($className);
        if ($target === null || $target === $className) {
            return;
        }

        $exists = class_exists($target)
            || interface_exists($target)
            || trait_exists($target)
            || enum_exists($target);

        if ($exists) {
            class_alias($target, $className, false);
        }
    }

    private static function resolvePrefixedAlias(string $className): ?string
    {
        foreach (self::PREFIX_ALIASES as $legacyPrefix => $newPrefix) {
            if (str_starts_with($className, $legacyPrefix)) {
                return $newPrefix . substr($className, strlen($legacyPrefix));
            }
        }

        return null;
    }
}
