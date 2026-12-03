<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Validation;

use Bitrix\Main\Error;
use RuntimeException;

final class InvalidStrategyConfiguration extends RuntimeException
{
    /** @param list<Error> $errors */
    public function __construct(private readonly array $errors)
    {
        parent::__construct('Некорректная конфигурация стратегий доступа');
    }

    /** @return list<Error> */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
