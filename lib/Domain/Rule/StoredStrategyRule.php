<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Rule;

use Sholokhov\Featureflag\Domain\Strategy\StrategyRegistryInterface;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;
use Sholokhov\Featureflag\Domain\DTO\FeatureStrategyConfiguration;
use Throwable;

/** Applies the feature's persisted strategy configuration as an access policy. */
final readonly class StoredStrategyRule
{
    /**
     * @param list<FeatureStrategyConfiguration> $items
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
            try {
                $strategy = $this->registry->get($item->type);
                if ($strategy !== null && $strategy->isEnabled($item->config, $this->context)) {
                    return true;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return false;
    }
}
