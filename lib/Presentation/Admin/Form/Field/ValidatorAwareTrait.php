<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Form\Field;

use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Validator\FieldValidatorInterface;
use Bitrix\Main\Result;

trait ValidatorAwareTrait
{
    /**
     * Валидаторы значения свойства
     *
     * @var FieldValidatorInterface[]
     */
    protected array $validators = [];

    /**
     * Добавление валидатора значения свойства
     *
     * @param FieldValidatorInterface $validator
     * @return $this
     */
    public function addValidator(FieldValidatorInterface $validator): static
    {
        $this->validators[] = $validator;
        return $this;
    }

    /**
     * Валидация значения на основе конфигурации свойства
     *
     * @param mixed $value
     * @return Result
     */
    public function validateValue(mixed $value): Result
    {
        $result = new Result();

        if ($this->isRequired() && $this->isEmptyValue($value)) {
            $result->addError($this->createError(
                $this->requiredMessage ?: sprintf('Заполните поле "%s".', $this->getName())
            ));
        }

        foreach ($this->validators as $validator) {
            $validateResult = $validator->validate($value, $this);
            if (!$validateResult->isSuccess()) {
                $result->addErrors($validateResult->getErrors());
            }
        }

        return $result;
    }
}