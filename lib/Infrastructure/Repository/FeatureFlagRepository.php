<?php

declare(strict_types=1);

namespace Sholokhov\FeatureFlag\Infrastructure\Repository;

use Bitrix\Main\Error;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Query\Query;
use Exception;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagSort;
use Sholokhov\Featureflag\Infrastructure\Query\FeatureFlagQueryBuilder;
use Sholokhov\FeatureFlag\Infrastructure\Result\FeatureResult;
use Throwable;

use Sholokhov\Featureflag\ORM\FeatureTable;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\FeatureFlag\Infrastructure\Result\FailureResultTrait;
use Sholokhov\Featureflag\Infrastructure\Persistence\FeatureFlagMapper;

use Bitrix\Main\Result;
use Bitrix\Main\SystemException;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\DB\DuplicateEntryException;

/**
 * Определяет операции получения, сохранения и удаления доменных сущностей фича-флагов
 *
 * @final
 */
final class FeatureFlagRepository implements FeatureFlagRepositoryInterface, LoggerAwareInterface
{
    use FailureResultTrait,
        LoggerAwareTrait;

    /**
     * @param FeatureFlagMapper         $mapper
     * @param class-string<DataManager> $dataManager
     * @param FeatureFlagQueryBuilder   $queryBuilder
     */
    public function __construct(
        private readonly FeatureFlagMapper $mapper,
        private readonly string $dataManager,
        private readonly FeatureFlagQueryBuilder $queryBuilder
    ) {
    }

    /**
     * Поиск фича-флагов согласно параметрам поиска
     *
     * @param FeatureFlagCriteria $criteria
     *
     * @return iterable<FeatureFlag>
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public function find(FeatureFlagCriteria $criteria): iterable
    {
        $iterator = $this->queryBuilder->build($criteria)->exec();

        while ($entity = $iterator->fetchObject()) {
            yield $this->mapper->toDomain($entity);
        }
    }

    /**
     * Возвращает первый найденный фича-флаг
     *
     * @param FeatureFlagCriteria $criteria
     *
     * @return FeatureFlag|null
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public function findOne(FeatureFlagCriteria $criteria): ?FeatureFlag
    {
        $entity = $this->queryBuilder->build($criteria)
            ->setLimit(1)
            ->exec()
            ->fetchObject();

        return $entity !== null
            ? $this->mapper->toDomain($entity)
            : null;
    }

    /**
     * Возвращает фича-флаг по символьному коду
     *
     * При первом вызове выполняет загрузку всех флагов в runtime-кеш.
     * Если флаг не найден или загрузка завершилась ошибкой, возвращает null.
     *
     * @param string $code Символьный код фичи
     *
     * @return FeatureFlag|null
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public function findByCode(string $code): ?FeatureFlag
    {
        return $this->findOne(
            new FeatureFlagCriteria(code: $code)
        );
    }

    /**
     * Удаляет фича-флаг по коду
     *
     * @param string $code
     *
     * @return Result
     * @throws Exception
     */
    public function deleteByCode(string $code): Result
    {
        return $this->getDataManager()::delete($code);
    }

    /**
     * Производит создание нового фича-флага
     *
     * @param FeatureFlag $flag
     *
     * @return FeatureResult
     */
    public function create(FeatureFlag $flag): FeatureResult
    {
        $createResult = new FeatureResult;

        try {
            $ormResult = $this->getDataManager()::add(
                $this->mapper->toPersistence($flag)
            );

            if (!$ormResult->isSuccess()) {
                return $createResult->addErrors($ormResult->getErrors());
            }

            return $createResult->setFeature(
                $this->mapper->toDomain($ormResult->getObject())
            );
        } catch (DuplicateEntryException) {
            $createResult->addError(
                new Error(
                    'Флаг с таким кодом уже существует',
                    'DUPLICATE_CODE',
                    ['field' => 'code']
                )
            );
        } catch (Throwable $e) {
            $this->logger?->error(
                message: "Ошибка создания фича-флага",
                context: [
                    'code' => $flag->code,
                    'exception' => $e,
                ]
            );

            return $createResult->addError(
                new Error('Ошибка при создании фича-флага')
            );
        }

        return $createResult;
    }

    /**
     * Обновляет существующую информацию фичи-флага
     *
     * @param FeatureFlag $flag
     *
     * @return FeatureResult
     */
    public function update(FeatureFlag $flag): FeatureResult
    {
        $updateResult = new FeatureResult;

        try {
            $ormResult = $this->getDataManager()::update(
                $flag->code,
                $this->mapper->toPersistence($flag)
            );

            if (!$ormResult->isSuccess()) {
                return $updateResult->addErrors($ormResult->getErrors());
            }

            return $updateResult->setFeature(
                $this->mapper->toDomain($ormResult->getObject())
            );
        } catch (Throwable $e) {
            $this->logger?->error(
                message: "Ошибка обновления фича-флага",
                context: [
                    'code' => $flag->code,
                    'exception' => $e,
                ]
            );

            return $updateResult->addError(
                new Error('Ошибка обновления фича-флага')
            );
        }
    }

    /**
     * Возвращает ORM объект взаимодействия с базой данных
     *
     * @return class-string<DataManager>
     */
    private function getDataManager(): string
    {
        return FeatureTable::class;
    }
}