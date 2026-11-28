<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Compatibility;


use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\Error;
use Bitrix\Main\ORM\Data\AddResult;
use Bitrix\Main\Result;
use DateTimeImmutable;
use RuntimeException;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag as FeatureFlagEntity;
use Sholokhov\Featureflag\Presentation\Http\Compatibility\FeatureFlagPayload;

use Throwable;

/**
 * Backward-compatible public facade.
 *
 * Application behavior is delegated to use cases; this class only adapts the
 * historic static API and Bitrix Result return types.
 */
final class Feature
{
    public static function isEnabled(string $code): bool
    {
        try {
            return ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\EvaluateFeatureFlag::class)->execute($code);
        } catch (Throwable $exception) {
            LegacyLogger::write($exception);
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
            if (self::isDisabled($code)) {
                return false;
            }
        }

        return true;
    }

    /** Compatibility adapter for the former Bitrix request payload. */
    public static function register(FeatureFlagPayload $payload): AddResult
    {
        $result = new AddResult();
        $validation = $payload->validate();

        if (!$validation->isSuccess()) {
            return $result->addErrors($validation->getErrors());
        }

        try {
            $removePlannedAt = null;
            if ($payload->removePlannedAt !== '') {
                $removePlannedAt = DateTimeImmutable::createFromFormat('!d.m.Y', $payload->removePlannedAt);
                if ($removePlannedAt === false) {
                    return $result->addError(new Error('Плановая дата удаления указана некорректно'));
                }
            }

            $created = ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag::class)->execute(new FeatureFlagEntity(
                code: trim($payload->code),
                name: trim($payload->name),
                description: trim($payload->description),
                enabled: $payload->enabled,
                tagId: $payload->tagId > 0 ? $payload->tagId : null,
                removePlannedAt: $removePlannedAt,
                strategies: $payload->strategies,
            ));

            return $result->setData(['code' => $created->getCode()]);
        } catch (Throwable $exception) {
            LegacyLogger::write($exception);

            return $result->addError(new Error($exception->getMessage()));
        }
    }

    public static function enabled(string $code): Result
    {
        return self::toggle($code, true);
    }

    public static function disabled(string $code): Result
    {
        return self::toggle($code, false);
    }

    public static function unRegister(string $code): Result
    {
        try {
            ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag::class)->execute($code);

            return (new Result())->setData(['code' => $code]);
        } catch (Throwable $exception) {
            LegacyLogger::write($exception);

            return self::errorResult('Ошибка удаления фичи');
        }
    }

    public static function getByCode(string $code): ?FeatureFlag
    {
        try {
            $feature = ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\GetFeatureFlag::class)->execute($code);

            return new FeatureFlag($feature);
        } catch (Throwable) {
            return null;
        }
    }

    private static function toggle(string $code, bool $enabled): Result
    {
        try {
            $feature = ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\SetFeatureFlagEnabled::class)->execute($code, $enabled);

            return (new Result())->setData([
                'flag' => new FeatureFlag($feature),
            ]);
        } catch (Throwable $exception) {
            LegacyLogger::write($exception);

            return self::errorResult($enabled ? 'Ошибка активации фичи' : 'Ошибка деактивации фичи');
        }
    }

    private static function errorResult(string $message): Result
    {
        return (new Result())->addError(new Error($message));
    }
}
