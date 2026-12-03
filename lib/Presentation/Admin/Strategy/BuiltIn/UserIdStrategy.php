<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn;

use Sholokhov\Featureflag\Presentation\Admin\Form\Field\EntitySelector\UserField;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\FieldInterface;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Normalizer\ListNormalizer;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Validator\PositiveIntegerListValidator;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyAvailability;

use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;

/**
 * Стратегия доступа по ID пользователей.
 */
final class UserIdStrategy extends AbstractStrategy
{
    /**
     * Возвращает код стратегии.
     *
     * @return string
     */
    public function getCode(): string
    {
        return 'user_ids';
    }

    /**
     * Возвращает название стратегии для UI.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'Пользователи';
    }

    /**
     * Возвращает описание стратегии для UI.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Включает флаг только для выбранных ID пользователей.';
    }

    /**
     * Возвращает схему полей формы.
     *
     * @return FieldInterface[]
     */
    public function getFields(): array
    {
        return [
            (new UserField('userIds'))
                ->setName('ID пользователей')
                ->setRequired(true, 'Укажите хотя бы один ID пользователя.')
                ->setNormalizer(static fn(mixed $value): array => ListNormalizer::positiveIntegers($value))
                ->setDenormalizer(static fn(mixed $value): string => ListNormalizer::denormalize($value))
                ->addValidator(new PositiveIntegerListValidator('Некорректный ID пользователя: %s'))
        ];
    }

    /**
     * Проверяет, доступна ли стратегия в текущем окружении.
     *
     * @return StrategyAvailability
     * @throws LoaderException
     */
    public function getAvailability(): StrategyAvailability
    {
        return Loader::includeModule('ui')
            ? StrategyAvailability::available()
            : StrategyAvailability::unavailableModule('ui');
    }

}
