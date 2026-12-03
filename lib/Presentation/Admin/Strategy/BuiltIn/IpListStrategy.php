<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn;

use Sholokhov\Featureflag\Presentation\Admin\Form\Field\FieldInterface;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Normalizer\IpNormalizer;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Normalizer\ListNormalizer;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\TextareaField;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Validator\IpAddressListValidator;

/**
 * Стратегия доступа по списку IP-адресов.
 */
final class IpListStrategy extends AbstractStrategy
{
    /**
     * Возвращает код стратегии.
     *
     * @return string
     */
    public function getCode(): string
    {
        return 'ip_list';
    }

    /**
     * Возвращает название стратегии для UI.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'Определённые IP';
    }

    /**
     * Возвращает описание стратегии для UI.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Включает флаг только для перечисленных IP-адресов.';
    }

    /**
     * Возвращает схему полей формы.
     *
     * @return FieldInterface[]
     */
    public function getFields(): array
    {
        return [
            (new TextareaField('ips'))
                ->setName('IP-адреса')
                ->setPlaceholder('127.0.0.1, 10.0.0.5')
                ->setRequired(true, 'Укажите хотя бы один IP-адрес.')
                ->setNormalizer(static fn(mixed $value): array => IpNormalizer::addressList($value))
                ->setDenormalizer(static fn(mixed $value): string => ListNormalizer::denormalize($value))
                ->addValidator(new IpAddressListValidator())
                ->setRegexMask('[^0-9A-Fa-f:.,;\s]')
        ];
    }

}
