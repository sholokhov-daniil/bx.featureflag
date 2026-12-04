<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Entity;

use InvalidArgumentException;

enum TagColor: string
{
    case Gray = '#64748b';
    case Blue = '#3974cf';
    case Purple = '#7955b6';
    case Teal = '#16877e';
    case Amber = '#b57925';
    case Green = '#37835a';
    case Sky = '#2786b5';
    case Olive = '#76872f';
    case Orange = '#c26836';
    case Red = '#bd5057';
    case Pink = '#b85b87';
    case Brown = '#8a6954';

    public static function fromValue(string $value): self
    {
        $color = self::tryFrom(strtolower(trim($value)));
        if ($color === null) {
            throw new InvalidArgumentException('Tag color is not supported');
        }

        return $color;
    }
}
