<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Response\Feature;

use Bitrix\Main\Type\Contract\Arrayable;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\DTO\FeatureStrategyConfiguration;

/** Stable HTTP representation of a feature flag. */
final readonly class FeatureResponse implements Arrayable
{
    /** @param list<array{type: string, config: array<string, mixed>}> $strategies */
    public function __construct(
        public string $code,
        public string $name,
        public string $description,
        public bool $enabled,
        public ?int $tagId,
        public string $removePlannedAt,
        public array $strategies,
    ) {
    }

    public static function fromEntity(FeatureFlag $feature): self
    {
        return new self(
            code: $feature->code,
            name: $feature->name,
            description: $feature->description,
            enabled: $feature->enabled,
            tagId: $feature->tagId,
            removePlannedAt: $feature->removePlannedAt?->format('d.m.Y') ?? '',
            strategies: array_map(
                static fn (FeatureStrategyConfiguration $strategy): array => $strategy->toArray(),
                $feature->strategies,
            ),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'enabled' => $this->enabled,
            'tagId' => $this->tagId,
            'removePlannedAt' => $this->removePlannedAt,
            'strategies' => $this->strategies,
        ];
    }
}
