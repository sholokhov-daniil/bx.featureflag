<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Form\Field\EntitySelector\Entities;

use ArrayAccess;

/** @implements ArrayAccess<string, mixed> */
class EntityItem implements ArrayAccess
{
    /** @var array<string, mixed> */
    protected array $container = [
        'dynamicLoad' => true,
        'dynamicSearch' => true,
    ];

    public function __construct(string $id)
    {
        $this['id'] = $id;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->container;
    }

    public function setDynamicLoad(bool $value = false): self
    {
        $this['dynamicLoad'] = $value;
        return $this;
    }

    public function setDynamicSearch(bool $value = false): self
    {
        $this['dynamicSearch'] = $value;
        return $this;
    }

    /** @param array<string, mixed> $options */
    public function setOptions(array $options): self
    {
        $this['options'] = $options;
        return $this;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->container[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->container[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->container[$offset] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->container[$offset]);
    }
}