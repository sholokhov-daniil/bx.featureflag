<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Strategy\Access;

use Sholokhov\Featureflag\Domain\Strategy\FeatureAccessStrategyInterface;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

final class SiteIdAccessStrategy implements FeatureAccessStrategyInterface
{
    public function getCode(): string
    {
        return 'site_ids';
    }

    public function isEnabled(array $config, FeatureContext $context): bool
    {
        if ($context->siteId === null || trim($context->siteId) === '') {
            return false;
        }

        return in_array($context->siteId, $this->values($config['siteIds'] ?? []), true);
    }

    /** @return list<string> */
    private function values(mixed $value): array
    {
        $items = is_array($value) ? $value : preg_split('/[,;\\s]+/', (string)$value);

        return array_values(array_unique(array_filter(
            array_map(static fn(mixed $item): string => trim((string)$item), $items ?: []),
            static fn(string $item): bool => $item !== '',
        )));
    }
}
