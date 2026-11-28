<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Rule;

use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

final readonly class UserIdRule implements FeatureRuleInterface
{
    /** @var list<int> */
    private array $userIds;

    /** @param array<int|string> $userIds @param list<string> $supportedCodes */
    public function __construct(array $userIds, private array $supportedCodes = [])
    {
        $this->userIds = array_values(array_unique(array_filter(
            array_map(static fn(mixed $id): int => (int)$id, $userIds),
            static fn(int $id): bool => $id > 0,
        )));
    }

    public function isSupported(string $code): bool
    {
        return $this->supportedCodes === [] || in_array($code, $this->supportedCodes, true);
    }

    public function isEnabled(string $code, FeatureContext $context): bool
    {
        return $context->userId > 0 && in_array($context->userId, $this->userIds, true);
    }
}
