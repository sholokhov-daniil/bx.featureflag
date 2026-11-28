<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Rule;

use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;

final readonly class IsAdminRule implements FeatureRuleInterface
{
    /** @param list<string> $supportedCodes */
    public function __construct(private array $supportedCodes = [])
    {
    }

    public function isSupported(string $code): bool
    {
        return $this->supportedCodes === [] || in_array($code, $this->supportedCodes, true);
    }

    public function isEnabled(string $code, FeatureContext $context): bool
    {
        return $context->isAdmin;
    }
}
