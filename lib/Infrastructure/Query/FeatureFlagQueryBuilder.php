<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Query;

use Bitrix\Main\ORM\Data\DataManager;
use Sholokhov\Featureflag\Infrastructure\Persistence\FeatureFlagFields;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagSort;

use Bitrix\Main\ORM\Query\Query;
use Bitrix\Main\SystemException;
use Bitrix\Main\ArgumentException;

/**
 * Построитель ORM-запросов для поиска фича-флагов.
 *
 * Преобразует доменные критерии поиска в ORM запрос
 *
 * @final
 */
final readonly class FeatureFlagQueryBuilder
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
     * Формирует ORM-запрос по заданным критериям.
     *
     * @param FeatureFlagCriteria       $criteria
     *
     * @return Query
     * @throws ArgumentException
     * @throws SystemException
     */
    public function build(FeatureFlagCriteria $criteria): Query
    {
        $query = $this->dataManager::query()
            ->setSelect(['*']);

        if ($criteria->code !== null) {
            $query->where(
                FeatureFlagFields::Code->value,
                $criteria->code
            );
        }

        if ($criteria->name !== null) {
            $query->where(
                FeatureFlagFields::Name->value,
                $criteria->name
            );
        }

        if ($criteria->enabled !== null) {
            $query->where(
                FeatureFlagFields::Enabled->value,
                $criteria->enabled ? 'Y' : 'N'
            );
        }

        if ($criteria->tagId !== null) {
            $query->where(
                FeatureFlagFields::TagId->value,
                $criteria->tagId
            );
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
     * @param FeatureFlagSort $sort
     *
     * @return array<string, string>
     */
    private function resolveOrder(FeatureFlagSort $sort): array
    {
        $order = match ($sort) {
            FeatureFlagSort::CreatedAtAsc => [
                FeatureFlagFields::DateCreate->value => 'ASC',
            ],
            FeatureFlagSort::CreatedAtDesc => [
                FeatureFlagFields::DateCreate->value => 'DESC',
            ],
            FeatureFlagSort::NameAsc => [
                FeatureFlagFields::Name->value => 'ASC',
            ],
            FeatureFlagSort::NameDesc => [
                FeatureFlagFields::Name->value => 'DESC',
            ],
            FeatureFlagSort::CreatedAtDescNameAsc => [
                FeatureFlagFields::DateCreate->value => 'DESC',
                FeatureFlagFields::Name->value => 'ASC',
            ],
        };

        return [
            ...$order,
            FeatureFlagFields::Code->value => 'ASC',
        ];
    }
}