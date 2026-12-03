<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Strategy\Access;

use Sholokhov\Featureflag\Domain\Strategy\FeatureAccessStrategyInterface;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;
use Sholokhov\Featureflag\Domain\ValueObject\IpAddress;

final class IpRangeAccessStrategy implements FeatureAccessStrategyInterface
{
    public function getCode(): string
    {
        return 'ip_range';
    }

    public function isEnabled(array $config, FeatureContext $context): bool
    {
        $ip = $context->ipAddress === null ? null : IpAddress::parse($context->ipAddress);
        $from = IpAddress::parse((string)($config['from'] ?? ''));
        $to = IpAddress::parse((string)($config['to'] ?? ''));

        if ($ip === null || $from === null || $to === null
            || !$ip->isSameVersion($from) || !$ip->isSameVersion($to)
            || !$from->isSameVersion($to)) {
            return false;
        }

        return $ip->compare($from) >= 0 && $ip->compare($to) <= 0;
    }
}
