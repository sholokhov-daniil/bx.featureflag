<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Input;

/** Transport-neutral input shared by the module's presentation adapters. */
readonly class FeatureFlagData
{
    /**
     * @param list<array{type: string, config: array<string, mixed>}> $strategies
     */
    public function __construct(
        public string $code,
        public string $name,
        public bool $enabled,
        public string $description = '',
        public ?int $tagId = null,
        public string $removePlannedAt = '',
        public array $strategies = [],
    ) {
    }
}
