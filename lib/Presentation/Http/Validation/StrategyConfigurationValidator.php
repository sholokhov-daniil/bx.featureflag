<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Validation;

use Bitrix\Main\Error;
use Bitrix\Main\ObjectNotFoundException;
use Bitrix\Main\Result;
use Psr\Container\NotFoundExceptionInterface;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyRegistryInterface;

/** Normalizes and validates strategy settings submitted by the admin UI. */
class StrategyConfigurationValidator
{
    public function __construct(private readonly StrategyRegistryInterface $registry)
    {
    }

    /** @param array<string, mixed> $strategy */
    public function validate(array $strategy): Result
    {
        $type = trim((string)($strategy['type'] ?? ''));
        $config = $strategy['config'] ?? [];

        if ($type === '') {
            return $this->error('Не выбран тип стратегии доступа');
        }

        if (!is_array($config)) {
            return $this->error('Некорректная конфигурация стратегии доступа');
        }

        $strategyDefinition = $this->registry->get($type);
        if ($strategyDefinition === null) {
            return $this->error("Стратегия `{$type}` не зарегистрирована");
        }

        $availability = $strategyDefinition->getAvailability();
        if (!$availability->isAvailable()) {
            $reason = $availability->getReason();

            return $this->error($reason !== '' ? $reason : "Стратегия `{$type}` недоступна");
        }

        $normalization = $strategyDefinition->normalizeConfig($config);
        if (!$normalization->isSuccess()) {
            return $normalization;
        }

        $normalizedConfig = $normalization->getData()['config'] ?? [];
        if (!is_array($normalizedConfig)) {
            return $this->error("Стратегия `{$type}` вернула некорректную конфигурацию");
        }

        return (new Result())->setData([
            'strategy' => ['type' => $type, 'config' => $normalizedConfig],
            'config' => $normalizedConfig,
        ]);
    }

    /** @param array<mixed> $strategies */
    public function validateBulk(array $strategies): Result
    {
        $result = new Result();
        $normalizedStrategies = [];

        foreach ($strategies as $item) {
            if (!is_array($item)) {
                $result->addErrors($this->error('Некорректная стратегия доступа')->getErrors());
                continue;
            }

            $validation = $this->validate($item);
            if (!$validation->isSuccess()) {
                $result->addErrors($validation->getErrors());
                continue;
            }

            $normalized = $validation->getData()['strategy'] ?? null;
            if (is_array($normalized)) {
                $normalizedStrategies[] = $normalized;
            }
        }

        return $result->setData(['strategies' => $normalizedStrategies]);
    }

    private function error(string $message): Result
    {
        return (new Result())->addError(new Error($message, '', ['field' => 'strategies']));
    }
}
