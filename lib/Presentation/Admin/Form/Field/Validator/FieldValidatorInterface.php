<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Form\Field\Validator;

use Bitrix\Main\Result;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\FieldInterface;

interface FieldValidatorInterface
{
    /**
     * Валидация значения свойства
     *
     * @param mixed $value
     * @param FieldInterface $field
     * @return Result
     */
    public function validate(mixed $value, FieldInterface $field): Result;
}