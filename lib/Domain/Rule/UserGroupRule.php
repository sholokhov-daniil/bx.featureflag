<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Rule;

use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

final readonly class UserGroupRule implements FeatureRuleInterface
{
    /** @var list<int> */
    private array $groupIds;

    /** @param array<int|string> $groupIds @param list<string> $supportedCodes */
    public function __construct(array $groupIds, private array $supportedCodes = [])
    {
        $this->groupIds = $this->normalizeIds($groupIds);
    }

    public function isSupported(string $code): bool
    {
        return $this->supportedCodes === [] || in_array($code, $this->supportedCodes, true);
    }

    public function isEnabled(string $code, FeatureContext $context): bool
    {
        return $this->groupIds !== []
            && array_intersect($this->groupIds, $context->userGroupIds) !== [];
    }

    /** @param array<int|string> $ids @return list<int> */
    private function normalizeIds(array $ids): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn(mixed $id): int => (int)$id, $ids),
            static fn(int $id): bool => $id > 0,
        )));
    }
}
