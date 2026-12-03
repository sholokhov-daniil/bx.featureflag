<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Persistence;

use Sholokhov\Featureflag\Infrastructure\Persistence\Orm\FeatureTable;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\DTO\FeatureStrategyConfiguration;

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
            strategies: $this->toDomainStrategies($entity->get(FeatureTable::FIELD_STRATEGIES)),
            dateCreate: $this->toDomainDate($entity->get(FeatureTable::FIELD_DATE_CREATE)),
            dateUpdate: $this->toDomainDate($entity->get(FeatureTable::FIELD_DATE_UPDATE)),
            createdBy: ($createdBy = $entity->get(FeatureTable::FIELD_CREATED_BY)) === null ? null : (int)$createdBy,
            updatedBy: ($updatedBy = $entity->get(FeatureTable::FIELD_UPDATED_BY)) === null ? null : (int)$updatedBy,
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
            FeatureTable::FIELD_NAME => $flag->name,
            FeatureTable::FIELD_DESCRIPTION => $flag->description,
            FeatureTable::FIELD_ENABLED => $flag->enabled,
            FeatureTable::FIELD_TAG_ID => $flag->tagId,
            FeatureTable::REMOVE_PLANNED_AT => $this->toPersistenceDate($flag->removePlannedAt),
            FeatureTable::FIELD_STRATEGIES => array_map(
                static fn (FeatureStrategyConfiguration $strategy): array => $strategy->toArray(),
                $flag->strategies,
            ),
        ];
    }

    private function toDomainDate(mixed $value): ?DateTimeImmutable
    {
        if ($value instanceof \Bitrix\Main\Type\Date) {
            return new DateTimeImmutable($value->format('Y-m-d H:i:sP'));
        }

        if (!$value instanceof DateTimeInterface) {
            return null;
        }

        return DateTimeImmutable::createFromInterface($value);
    }

    /** @return list<FeatureStrategyConfiguration> */
    private function toDomainStrategies(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        $strategies = [];
        foreach ($value as $item) {
            if (!is_array($item)) {
                continue;
            }

            $type = $item['type'] ?? null;
            $config = $item['config'] ?? [];
            if (!is_string($type) || !is_array($config)) {
                continue;
            }

            $stringKeyedConfig = [];
            foreach ($config as $key => $configValue) {
                if (is_string($key)) {
                    $stringKeyedConfig[$key] = $configValue;
                }
            }

            $strategies[] = new FeatureStrategyConfiguration($type, $stringKeyedConfig);
        }

        return $strategies;
    }

    private function toPersistenceDate(?DateTimeImmutable $value): ?\Bitrix\Main\Type\DateTime
    {
        return $value === null
            ? null
            : \Bitrix\Main\Type\DateTime::createFromPhp(\DateTime::createFromImmutable($value));
    }
}
