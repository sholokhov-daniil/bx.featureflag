<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Repository;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;

use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
/**
 * Контракт репозитория фича-флагов.
 *
 * Определяет операции получения, сохранения и удаления
 * доменных сущностей фича-флагов.
 */
interface FeatureFlagRepositoryInterface
{
    /**
     * Поиск фича-флагов согласно параметрам поиска
     *
     * @param FeatureFlagCriteria $criteria
     *
     * @return iterable<FeatureFlag>
     */
    public function find(FeatureFlagCriteria $criteria): iterable;

    /**
     * Возвращает первый найденный фича-флаг
     *
     * @param FeatureFlagCriteria $criteria
     *
     * @return FeatureFlag|null
     */
    public function findOne(FeatureFlagCriteria $criteria): ?FeatureFlag;

    /**
     * Возвращает фича-флаг по его уникальному символьному коду.
     *
     * @param string $code Символьный код флага.
     *
     * @return FeatureFlag|null Найденный флаг или null, если он не существует.
     */
    public function findByCode(string $code): ?FeatureFlag;

    /** @return array<int, array{total: int, enabled: int}> */
    public function usageCountsByTag(): array;

    /**
     * Удаляет фича-флаг по его уникальному символьному коду.
     *
     * @param string $code Символьный код удаляемого флага.
     *
     * @return void
     */
    public function deleteByCode(string $code): void;

    /**
     * Производит создание нового фича-флага
     *
     * @param FeatureFlag $flag
     *
     * @return FeatureFlag
     */
    public function create(FeatureFlag $flag): FeatureFlag;

    /**
     * Обновляет существующую информацию фичи-флага
     *
     * @param FeatureFlag $flag
     *
     * @return FeatureFlag
     */
    public function update(FeatureFlag $flag): FeatureFlag;
}
