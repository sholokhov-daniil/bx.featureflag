<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Strategy\Access;

use Sholokhov\Featureflag\Domain\Strategy\FeatureAccessStrategyInterface;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

final class UserGroupAccessStrategy implements FeatureAccessStrategyInterface
{
    public function getCode(): string
    {
        return 'user_groups';
    }

    public function isEnabled(array $config, FeatureContext $context): bool
    {
        return array_intersect(
            $context->userGroupIds,
            $this->positiveIds($config['groupIds'] ?? []),
        ) !== [];
    }

    /** @return list<int> */
    private function positiveIds(mixed $value): array
    {
        $items = is_array($value) ? $value : preg_split('/[,;\\s]+/', (string)$value);

        return array_values(array_unique(array_filter(
            array_map(static fn(mixed $item): int => (int)$item, $items ?: []),
            static fn(int $item): bool => $item > 0,
        )));
    }
}
