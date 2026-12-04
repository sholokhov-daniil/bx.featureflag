<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Persistence;

use Sholokhov\Featureflag\Domain\Entity\Tag;
use Sholokhov\Featureflag\Infrastructure\Persistence\Orm\FeatureTagTable;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\ORM\Objectify\EntityObject;
use Bitrix\Main\SystemException;

/**
 * Маппер доменной сущности тега фича-флага.
 *
 * Обеспечивает двустороннее преобразование данных между
 * доменной сущностью и Bitrix ORM.
 *
 * Отвечает исключительно за преобразование данных.
 * Не выполняет запросы к базе данных, валидацию бизнес-правил
 * и управление жизненным циклом тега фича-флагов.
 */
final class TagMapper
{
    /**
     * Преобразует ORM-сущность Bitrix в доменную сущность фича-флага.
     *
     * Извлекает значения полей ORM и создаёт независимый от инфраструктуры экземпляр.
     *
     * @param EntityObject $entity ORM-сущность тега фича-флага.
     *
     * @return Tag
     * @throws ArgumentException
     * @throws SystemException
     */
    public function toDomain(EntityObject $entity): Tag
    {
        return new Tag(
            id: $entity->getId(),
            name: (string)$entity->get(FeatureTagTable::FIELD_NAME),
            sort: (int)$entity->get(FeatureTagTable::FIELD_SORT),
            color: (string)$entity->get(FeatureTagTable::FIELD_COLOR),
        );
    }

    /**
     * Преобразует доменную сущность тега фича-флага в данные для Bitrix ORM.
     *
     * Формирует ассоциативный массив полей, используемый
     * при создании или обновлении записи.
     *
     * Первичный ключ (ID) не включается в результат,
     * поскольку обрабатывается репозиторием отдельно.
     *
     * @param Tag $tag Доменная сущность тега.
     *
     * @return array<string, mixed>
     */
    public function toPersistence(Tag $tag): array
    {
        return [
            FeatureTagTable::FIELD_NAME => $tag->getName(),
            FeatureTagTable::FIELD_SORT => $tag->getSort(),
            FeatureTagTable::FIELD_COLOR => $tag->getColor(),
        ];
    }
}
