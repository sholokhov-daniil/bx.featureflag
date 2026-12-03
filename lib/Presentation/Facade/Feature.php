<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Facade;

use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\Error;
use Bitrix\Main\ORM\Data\AddResult;
use Bitrix\Main\ORM\Data\DeleteResult;
use RuntimeException;
use Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagFactory;
use Sholokhov\Featureflag\Presentation\Validation\InvalidStrategyConfiguration;
use Throwable;

/** Stable public facade for feature-flag consumers. */
final class Feature
{
    public static function isEnabled(string $code): bool
    {
        try {
            return ServiceLocator::getInstance()
                ->get(\Sholokhov\Featureflag\Application\UseCase\EvaluateFeatureFlag::class)
                ->execute($code);
        } catch (Throwable $exception) {
            self::log($exception);

            return false;
        }
    }

    public static function isDisabled(string $code): bool
    {
        return !self::isEnabled($code);
    }

    public static function when(string $code, callable $enabled, callable $disabled): void
    {
        self::isEnabled($code) ? $enabled() : $disabled();
    }

    public static function require(string $code): void
    {
        if (self::isDisabled($code)) {
            throw new RuntimeException("Feature '{$code}' is disabled");
        }
    }

    /** @param list<string> $codes */
    public static function any(array $codes): bool
    {
        foreach ($codes as $code) {
            if (self::isEnabled($code)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $codes */
    public static function all(array $codes): bool
    {
        foreach ($codes as $code) {
            if (!self::isEnabled($code)) {
                return false;
            }
        }

        return true;
    }

    public static function register(FeatureFlagInput $input): AddResult
    {
        $result = new AddResult();

        try {
            $feature = ServiceLocator::getInstance()
                ->get(FeatureFlagFactory::class)
                ->create($input);

            $created = ServiceLocator::getInstance()
                ->get(\Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag::class)
                ->execute($feature);

            return $result->setData(['code' => $created->code]);
        } catch (InvalidStrategyConfiguration $exception) {
            return $result->addErrors($exception->getErrors());
        } catch (Throwable $exception) {
            self::log($exception);

            return $result->addError(new Error($exception->getMessage()));
        }
    }

    public static function unregister(string $code): DeleteResult
    {
        $result = new DeleteResult();

        try {
            ServiceLocator::getInstance()
                ->get(\Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag::class)
                ->execute($code);

            return $result->setData(['code' => $code]);
        } catch (Throwable $exception) {
            self::log($exception);

            return $result->addError(new Error($exception->getMessage()));
        }
    }

    private static function log(Throwable $exception): void
    {
        AddMessage2Log($exception, 'sholokhov.featureflag');
    }
}
