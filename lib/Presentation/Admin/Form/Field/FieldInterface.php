<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Form\Field;

use Bitrix\Main\Result;
use Closure;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Validator\FieldValidatorInterface;

/**
 * Описание свойства конфигурации стратегии
 */
interface FieldInterface
{
    /**
     * Уникальный идентификатор свойства в рамках стратегии
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Хранимый тип данных стратегии
     *
     * @return FieldType
     */
    public function getType(): FieldType;

    /**
     * Название свойства
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Поле является обязательным
     *
     * @return bool
     */
    public function isRequired(): bool;

    /**
     * Значение является множественным
     *
     * @return bool
     */
    public function isMultiple(): bool;

    /**
     * Преобразование свойства в справочник
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;

    /**
     * Нормализация значения перед валидацией и сохранением
     *
     * @param mixed $value
     * @return mixed
     */
    public function normalizeValue(mixed $value): mixed;

    /**
     * Денормализация значения перед отдачей в UI
     *
     * @param mixed $value
     * @return mixed
     */
    public function denormalizeValue(mixed $value): mixed;

    /**
     * Валидация значения на основе конфигурации свойства
     *
     * @param mixed $value
     * @return Result
     */
    public function validateValue(mixed $value): Result;
}
