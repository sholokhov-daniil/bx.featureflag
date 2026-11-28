<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Strategy\Access;

use Sholokhov\Featureflag\Domain\Strategy\FeatureAccessStrategyInterface;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;
use Sholokhov\Featureflag\Domain\ValueObject\IpAddress;

final class IpListAccessStrategy implements FeatureAccessStrategyInterface
{
    public function getCode(): string
    {
        return 'ip_list';
    }

    public function isEnabled(array $config, FeatureContext $context): bool
    {
        $currentIp = $context->ipAddress === null ? null : IpAddress::parse($context->ipAddress);
        if ($currentIp === null) {
            return false;
        }

        foreach ($this->values($config['ips'] ?? []) as $value) {
            $candidate = IpAddress::parse($value);
            if ($candidate !== null && $candidate->canonical === $currentIp->canonical) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private function values(mixed $value): array
    {
        $items = is_array($value) ? $value : preg_split('/[,;\\s]+/', (string)$value);
        $result = [];

        foreach ($items ?: [] as $item) {
            $item = trim((string)$item);
            if ($item !== '') {
                $result[] = $item;
            }
        }

        return $result;
    }
}
