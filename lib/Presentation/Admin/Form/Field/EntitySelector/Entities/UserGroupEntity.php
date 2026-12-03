<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Form\Field\EntitySelector\Entities;

use Sholokhov\Featureflag\Presentation\Admin\EntitySelector\Provider\UserGroupProvider;

/**
 * Упрощенная сущность групп пользователей.
 */
class UserGroupEntity extends EntityItem
{
    public function __construct()
    {
        parent::__construct(UserGroupProvider::ENTITY_ID);
    }

    /** @param array<string, mixed> $options */
    public function setItemOptions(array $options): self
    {
        $this['itemOptions'] = $options;
        return $this;
    }

    public function addOption(string $name, mixed $value): self
    {
        $this->container['options'][$name] = $value;
        return $this;
    }
}
