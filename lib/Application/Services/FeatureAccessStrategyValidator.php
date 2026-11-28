<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Services;

use InvalidArgumentException;
use Sholokhov\Featureflag\Domain\Strategy\StrategyRegistryInterface;

/** Verifies that every configured feature strategy has a runtime policy. */
final readonly class FeatureAccessStrategyValidator
{
    public function __construct(private StrategyRegistryInterface $registry)
    {
    }

    /** @param list<array{type: string, config: array<string, mixed>}> $strategies */
    public function validate(array $strategies): void
    {
        foreach ($strategies as $strategy) {
            if ($this->registry->get($strategy['type']) === null) {
                throw new InvalidArgumentException(
                    sprintf('Feature access strategy "%s" is not registered', $strategy['type'])
                );
            }
        }
    }
}
