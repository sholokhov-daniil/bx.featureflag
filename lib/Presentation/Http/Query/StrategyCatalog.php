<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Query;

use Sholokhov\Featureflag\Presentation\Admin\Strategy\FeatureStrategyInterface;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyRegistryInterface;
use Throwable;

/** Builds the strategy catalog representation consumed by the admin UI. */
final readonly class StrategyCatalog
{
    public function __construct(private StrategyRegistryInterface $registry)
    {
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $items = [];

        foreach ($this->registry->getAll() as $strategy) {
            if (!$strategy instanceof FeatureStrategyInterface) {
                continue;
            }

            $availability = $strategy->getAvailability();
            $available = $availability->isAvailable();
            $reason = $available ? '' : $availability->getReason();
            $fields = [];

            if ($available) {
                try {
                    foreach ($strategy->getFields() as $field) {
                        $fields[] = $field->toArray();
                    }
                } catch (Throwable $exception) {
                    $available = false;
                    $reason = $exception->getMessage();
                }
            }

            $items[] = [
                'code' => $strategy->getCode(),
                'name' => $strategy->getName(),
                'description' => $strategy->getDescription(),
                'available' => $available,
                'unavailableReason' => $reason,
                'fields' => $fields,
            ];
        }

        return $items;
    }
}
