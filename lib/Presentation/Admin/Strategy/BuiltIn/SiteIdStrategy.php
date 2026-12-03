<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn;

use Sholokhov\Featureflag\Presentation\Admin\Form\Field\FieldInterface;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Normalizer\ListNormalizer;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\TextareaField;
use Sholokhov\Featureflag\Presentation\Admin\Form\Field\Validator\SiteIdListValidator;

/**
 * Стратегия доступа по текущему SITE_ID.
 */
final class SiteIdStrategy extends AbstractStrategy
{
    /**
     * Возвращает код стратегии.
     *
     * @return string
     */
    public function getCode(): string
    {
        return 'site_ids';
    }

    /**
     * Возвращает название стратегии для UI.
     *
     * @return string
     */
    public function getName(): string
    {
        return 'ID сайта';
    }

    /**
     * Возвращает описание стратегии для UI.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return 'Включает флаг только на перечисленных сайтах Bitrix.';
    }

    /**
     * Возвращает схему полей формы.
     *
     * @return FieldInterface[]
     */
    public function getFields(): array
    {
        return [
            (new TextareaField('siteIds'))
                ->setName('ID сайтов')
                ->setPlaceholder('s1, s2')
                ->setRequired(true, 'Укажите хотя бы один ID сайта.')
                ->setNormalizer(static fn(mixed $value): array => ListNormalizer::strings($value))
                ->setDenormalizer(static fn(mixed $value): string => ListNormalizer::denormalize($value))
                ->addValidator(new SiteIdListValidator())
        ];
    }

}
