<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Rule;

use Sholokhov\Featureflag\Domain\Strategy\StrategyRegistryInterface;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;
use Throwable;

/** Applies the feature's persisted strategy configuration as an access policy. */
final readonly class StoredStrategyRule
{
    /**
     * @param list<array{type: string, config: array<string, mixed>}> $items
     */
    public function __construct(
        private array $items,
        private StrategyRegistryInterface $registry,
        private FeatureContext $context,
    ) {
    }

    public function allows(): bool
    {
        foreach ($this->items as $item) {
            $type = (string)($item['type'] ?? '');
            $config = $item['config'] ?? [];

            if (!is_array($config)) {
                continue;
            }

            try {
                $strategy = $this->registry->get($type);
                if ($strategy !== null && $strategy->isEnabled($config, $this->context)) {
                    return true;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return false;
    }
}
