<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Exception;

use DomainException;

final class DuplicateTagName extends DomainException
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf('Tag "%s" already exists', $name));
    }
}
