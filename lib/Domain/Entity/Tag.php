<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Entity;

use InvalidArgumentException;

/**
 * Доменная сущность тега фича-флага
 *
 * Сущность не зависит от способа хранения данных и не выполняет
 * операции с базой данных.
 */
final class Tag
{
    private string $name;
    private string $color;
    private int $sort;
    private int $id;

    public function __construct(
        string $name,
        int $sort = 500,
        int $id = 0,
        string $color = '#64748b',
    )
    {
        $this->name = trim($name);
        $this->sort = $sort;
        $this->id = $id;
        $this->color = TagColor::fromValue($color)->value;
        $this->assertValidName($name);

        if ($id < 0 || $sort < 0) {
            throw new InvalidArgumentException('Tag ID and sort must be non-negative');
        }
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getSort(): int
    {
        return $this->sort;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function recolor(string $color): void
    {
        $this->color = TagColor::fromValue($color)->value;
    }

    public function rename(string $name): void
    {
        $this->assertValidName($name);
        $this->name = trim($name);
    }

    public function resort(int $sort): void
    {
        if ($sort < 0) {
            throw new InvalidArgumentException('Tag sort must be non-negative');
        }

        $this->sort = $sort;
    }

    private function assertValidName(string $name): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 255) {
            throw new InvalidArgumentException('Tag name is invalid');
        }
    }

}
