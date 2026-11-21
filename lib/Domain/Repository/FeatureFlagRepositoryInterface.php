<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Repository;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;

// TODO: Удалить зависимость
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
use Sholokhov\FeatureFlag\Infrastructure\Result\FeatureResult;

// TODO: Удалить зависимость
use Bitrix\Main\Result;

/**
 * Контракт репозитория фича-флагов.
 *
 * Определяет операции получения, сохранения и удаления
 * доменных сущностей фича-флагов.
 *
 * Не зависит от конкретного механизма хранения данных.
 * Реализация контракта находится в Infrastructure.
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

    /**
     * Удаляет фича-флаг по его уникальному символьному коду.
     *
     * @param string $code Символьный код удаляемого флага.
     *
     * @return Result
     */
    public function deleteByCode(string $code): Result;

    /**
     * Производит создание нового фича-флага
     *
     * @param FeatureFlag $flag
     *
     * @return FeatureResult
     */
    public function create(FeatureFlag $flag): FeatureResult;

    /**
     * Обновляет существующую информацию фичи-флага
     *
     * @param FeatureFlag $flag
     *
     * @return FeatureResult
     */
    public function update(FeatureFlag $flag): FeatureResult;
}