<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Services;

use Bitrix\Main\Error;
use Bitrix\Main\Result;
use Sholokhov\Featureflag\Field\FieldInterface;
use Sholokhov\Featureflag\ServiceProvider;
use Throwable;

class StrategyQueryService
{
    /**
     * Возвращает список зарегистрированных стратегий доступа.
     *
     * @return Result{items: array<int, array<string, mixed>>} Результат со списком стратегий.
     */
    public function strategyList(): Result
    {
        $result = new Result();

        try {
            /** @var array<int, array<string, mixed>> $items */
            $items = [];

            foreach (ServiceProvider::getStrategyRegistry()->getAll() as $strategy) {
                $availability = $strategy->getAvailability();
                $isAvailable = $availability->isAvailable();
                $unavailableReason = $isAvailable ? '' : $availability->getReason();
                $fields = [];

                if ($isAvailable) {
                    try {
                        $fields = array_map(
                            static fn(FieldInterface $field) => $field->toArray(),
                            $strategy->getFields()
                        );
                    } catch (Throwable $exception) {
                        $isAvailable = false;
                        $unavailableReason = $exception->getMessage();
                        $fields = [];
                    }
                }

                $items[] = [
                    'code' => $strategy->getCode(),
                    'name' => $strategy->getName(),
                    'description' => $strategy->getDescription(),
                    'available' => $isAvailable,
                    'unavailableReason' => $unavailableReason,
                    'fields' => $fields,
                ];
            }

            return $result->setData([
                'items' => $items,
            ]);
        } catch (Throwable $exception) {
            return $result->addError(new Error($exception->getMessage()));
        }
    }
}