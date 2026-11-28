<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Persistence;

use Sholokhov\Featureflag\Infrastructure\Persistence\Orm\FeatureTable;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\ORM\Objectify\EntityObject;
use Bitrix\Main\SystemException;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Маппер доменной сущности фича-флага.
 *
 * Обеспечивает двустороннее преобразование данных между
 * доменной сущностью и Bitrix ORM.
 *
 * Отвечает исключительно за преобразование данных.
 * Не выполняет запросы к базе данных, валидацию бизнес-правил
 * и управление жизненным циклом фича-флагов.
 */
final class FeatureFlagMapper
{
    /**
     * Преобразует ORM-сущность Bitrix в доменную сущность фича-флага.
     *
     * Извлекает значения полей ORM и создаёт независимый от инфраструктуры экземпляр {@see FeatureFlag}.
     *
     * @param EntityObject $entity ORM-сущность фича-флага.
     *
     * @return FeatureFlag
     * @throws ArgumentException
     * @throws SystemException
     */
    public function toDomain(EntityObject $entity): FeatureFlag
    {
        return new FeatureFlag(
            code: (string)$entity->get(FeatureTable::FIELD_CODE),
            name: (string)$entity->get(FeatureTable::FIELD_NAME),
            description: (string)$entity->get(FeatureTable::FIELD_DESCRIPTION),
            enabled: (bool)$entity->get(FeatureTable::FIELD_ENABLED),
            tagId: ($tagId = $entity->get(FeatureTable::FIELD_TAG_ID)) === null ? null : (int)$tagId,
            removePlannedAt: $this->toDomainDate($entity->get(FeatureTable::REMOVE_PLANNED_AT)),
            strategies: (array)$entity->get(FeatureTable::FIELD_STRATEGIES),
        );
    }

    /**
     * Преобразует доменную сущность фича-флага в данные для Bitrix ORM.
     *
     * Формирует ассоциативный массив полей, используемый
     * при создании или обновлении записи через {@see FeatureTable}.
     *
     * Первичный ключ (CODE) не включается в результат,
     * поскольку обрабатывается репозиторием отдельно.
     *
     * @param FeatureFlag $flag Доменная сущность фича-флага.
     *
     * @return array<string, mixed>
     */
    public function toPersistence(FeatureFlag $flag): array
    {
        return [
            FeatureTable::FIELD_NAME => $flag->getName(),
            FeatureTable::FIELD_DESCRIPTION => $flag->getDescription(),
            FeatureTable::FIELD_ENABLED => $flag->isEnabled(),
            FeatureTable::FIELD_TAG_ID => $flag->getTagId(),
            FeatureTable::REMOVE_PLANNED_AT => $this->toPersistenceDate($flag->getRemovePlannedAt()),
            FeatureTable::FIELD_STRATEGIES => $flag->getStrategies(),
        ];
    }

    private function toDomainDate(mixed $value): ?DateTimeImmutable
    {
        if (!$value instanceof DateTimeInterface) {
            return null;
        }

        return DateTimeImmutable::createFromInterface($value);
    }

    private function toPersistenceDate(?DateTimeImmutable $value): ?\Bitrix\Main\Type\DateTime
    {
        return $value === null
            ? null
            : \Bitrix\Main\Type\DateTime::createFromPhp($value);
    }
}
