<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Domain\Entity;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Domain\Entity\Tag;

final class TagTest extends TestCase
{
    public function testUsesNeutralColorByDefault(): void
    {
        $tag = new Tag('Интерфейс');

        self::assertSame('#64748b', $tag->getColor());
    }

    public function testCanChangeToPaletteColor(): void
    {
        $tag = new Tag('Интерфейс');

        $tag->recolor('#3974cf');

        self::assertSame('#3974cf', $tag->getColor());
    }

    public function testRejectsColorsOutsidePalette(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Tag('Интерфейс'))->recolor('red');
    }
}
