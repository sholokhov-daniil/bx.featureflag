<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Strategy;

use Sholokhov\Featureflag\Presentation\Admin\Form\Field\FieldInterface;

/** Presentation and validation metadata for configurable runtime strategies. */
interface FeatureStrategyInterface
{
    public function getCode(): string;

    public function getName(): string;

    public function getDescription(): string;

    public function getAvailability(): StrategyAvailability;

    /** @return FieldInterface[] */
    public function getFields(): array;

    /** @param array<string, mixed> $config
     * @return array<string, mixed> */
    public function normalizeConfig(array $config): array;
}
