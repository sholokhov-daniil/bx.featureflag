<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\DTO;

/** Normalized configuration for one feature access strategy. */
final readonly class FeatureStrategyConfiguration
{
    /** @param array<string, mixed> $config */
    public function __construct(
        public string $type,
        public array $config,
    ) {
    }

    /** @return array{type: string, config: array<string, mixed>} */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'config' => $this->config,
        ];
    }
}
