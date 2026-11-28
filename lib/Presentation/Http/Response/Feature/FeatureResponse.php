<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Response\Feature;

use Bitrix\Main\Type\Contract\Arrayable;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;

/** Stable HTTP representation of a feature flag. */
final readonly class FeatureResponse implements Arrayable
{
    /** @param array<int, array<string, mixed>> $strategies */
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
            code: $feature->getCode(),
            name: $feature->getName(),
            description: $feature->getDescription(),
            enabled: $feature->isEnabled(),
            tagId: $feature->getTagId(),
            removePlannedAt: $feature->getRemovePlannedAt()?->format('d.m.Y') ?? '',
            strategies: $feature->getStrategies(),
        );
    }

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
