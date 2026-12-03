<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Facade;

use Throwable;
use RuntimeException;

use Sholokhov\Featureflag\Presentation\Input\FeatureFlagData;
use Sholokhov\Featureflag\Presentation\Port\FeatureServiceFactoryInterface;
use Sholokhov\Featureflag\Presentation\Validation\InvalidStrategyConfiguration;

use Bitrix\Main\Error;
use Bitrix\Main\Result;

/**
 * Реализация публичного контракта поверх прикладных сценариев.
 *
 * Фабрика зависимостей передаётся конструктору в точке сборки модуля (.settings.php).
 * Класс не обращается к контейнеру; Bitrix Result и журналирование относятся
 * к адаптации прикладных сценариев для публичного PHP API.
 *
 * @see FeatureInterface Полное описание поведения и примеры использования.
 * @final
 */
final readonly class Feature implements FeatureInterface
{
    public function __construct(
        private FeatureServiceFactoryInterface $factory,
    ) {
    }

    /** @inheritDoc */
    public function isEnabled(string $code): bool
    {
        try {
            return $this->factory->getEvaluator()->execute($code);
        } catch (Throwable $exception) {
            $this->log($exception);

            return false;
        }
    }

    /** @inheritDoc */
    public function isDisabled(string $code): bool
    {
        return !$this->isEnabled($code);
    }

    /** @inheritDoc */
    public function when(string $code, callable $enabled, callable $disabled): void
    {
        $this->isEnabled($code) ? $enabled() : $disabled();
    }

    /** @inheritDoc */
    public function require(string $code): void
    {
        if ($this->isDisabled($code)) {
            throw new RuntimeException("Feature '$code' is disabled");
        }
    }

    /** @inheritDoc */
    public function any(array $codes): bool
    {
        return array_any($codes, $this->isEnabled(...));
    }

    /** @inheritDoc */
    public function all(array $codes): bool
    {
        return array_all($codes, $this->isEnabled(...));
    }

    /** @inheritDoc */
    public function register(FeatureFlagData $input): Result
    {
        $result = new Result();

        try {
            $feature = $this->factory->getInputFactory()->create($input);
            $created = $this->factory->getCreator()->execute($feature);

            return $result->setData(['feature' => $created]);
        } catch (InvalidStrategyConfiguration $exception) {
            return $result->addErrors($exception->getErrors());
        } catch (Throwable $exception) {
            $this->log($exception);

            return $result->addError(new Error($exception->getMessage()));
        }
    }

    /** @inheritDoc */
    public function unregister(string $code): Result
    {
        $result = new Result();

        try {
            $deleted = $this->factory->getDeleter()->execute($code);

            return $result->setData(['feature' => $deleted]);
        } catch (Throwable $exception) {
            $this->log($exception);

            return $result->addError(new Error($exception->getMessage()));
        }
    }

    private function log(Throwable $exception): void
    {
        AddMessage2Log($exception, 'sholokhov.featureflag');
    }
}
