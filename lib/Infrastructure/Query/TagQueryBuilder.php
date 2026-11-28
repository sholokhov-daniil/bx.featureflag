<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Query;

use Sholokhov\Featureflag\Domain\Repository\Criteria\Tag\TagSort;
use Sholokhov\Featureflag\Domain\Repository\Criteria\TagCriteria;
use Sholokhov\Featureflag\Infrastructure\Persistence\Orm\FeatureTagTable;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Query\Query;
use Bitrix\Main\SystemException;

/**
 * Построитель ORM-запросов для поиска тегов фича-флагов
 *
 * Преобразует доменные критерии поиска в ORM запрос
 *
 * @final
 */
final class TagQueryBuilder
{
    /**
     * @param class-string<DataManager> $dataManager
     */
    public function __construct(
        public string $dataManager
    )
    {
    }

    /**
     * Формирует ORM-запрос по заданным критериям
     *
     * @param TagCriteria $criteria
     *
     * @return Query
     * @throws ArgumentException
     * @throws SystemException
     */
    public function build(TagCriteria $criteria): Query
    {
        $query = $this->dataManager::query()
            ->setSelect(['*']);

        if ($criteria->id !== null) {
            $query->where(FeatureTagTable::FIELD_ID, $criteria->id);
        }

        if ($criteria->name !== null) {
            $query->where(FeatureTagTable::FIELD_NAME, trim($criteria->name));
        }

        $query->setOrder(
            $this->resolveOrder($criteria->sort)
        );

        if ($criteria->limit !== null) {
            $query->setLimit($criteria->limit);
        }

        if ($criteria->offset > 0) {
            $query->setOffset($criteria->offset);
        }

        return $query;
    }

    /**
     * Преобразует доменную сортировку в параметры ORM.
     *
     * @param TagSort $sort
     *
     * @return array<string, string>
     */
    private function resolveOrder(TagSort $sort): array
    {
        return match($sort) {
            TagSort::SortAscNameAscIdAsc => [
                FeatureTagTable::FIELD_SORT => 'ASC',
                FeatureTagTable::FIELD_NAME => 'ASC',
                FeatureTagTable::FIELD_ID => 'ASC',
            ]
        };
    }
}
