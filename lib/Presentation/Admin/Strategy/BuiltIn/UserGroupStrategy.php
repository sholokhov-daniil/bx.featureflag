<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn;

use Sholokhov\Featureflag\Presentation\Admin\Form\Field\EntitySelector\UserGroupField;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\FieldInterface;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Normalizer\ListNormalizer;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Validator\PositiveIntegerListValidator;

/**
 * Стратегия доступа по группам текущего пользователя.
 */
final class UserGroupStrategy extends AbstractStrategy
{
    /**
     * Возвращает код стратегии.
     *
     * @return string
     */
    public function getCode(): string
    {
        return 'user_groups';
    }

    /**
     * Возвращает название стратегии для UI.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'Группы пользователей';
    }

    /**
     * Возвращает описание стратегии для UI.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Включает флаг для пользователей из выбранных групп Bitrix.';
    }

    /**
     * Возвращает схему полей формы.
     *
     * @return FieldInterface[]
     */
    public function getFields(): array
    {
        return [
            (new UserGroupField('groupIds'))
                ->setName('Группы пользователей')
                ->setRequired(true, 'Укажите хотя бы один ID группы.')
                ->setNormalizer(static fn(mixed $value): array => ListNormalizer::positiveIntegers($value))
                ->setDenormalizer(static fn(mixed $value): string => ListNormalizer::denormalize($value))
                ->addValidator(new PositiveIntegerListValidator('Некорректный ID группы: %s'))
        ];
    }

}
