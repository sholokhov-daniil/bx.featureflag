<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\ValueObject;

final readonly class IpAddress
{
    private function __construct(
        public string $canonical,
        private string $packed,
    ) {
    }

    public static function parse(string $value): ?self
    {
        $value = trim($value);
        if (filter_var($value, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $packed = inet_pton($value);
        if ($packed === false) {
            return null;
        }

        $canonical = inet_ntop($packed);
        if ($canonical === false) {
            return null;
        }

        return new self(strtolower($canonical), $packed);
    }

    public function isSameVersion(self $other): bool
    {
        return strlen($this->packed) === strlen($other->packed);
    }

    public function compare(self $other): int
    {
        if (!$this->isSameVersion($other)) {
            throw new \InvalidArgumentException('IP addresses must have the same version');
        }

        return strcmp($this->packed, $other->packed);
    }
}
