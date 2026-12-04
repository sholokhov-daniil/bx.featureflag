<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Repository;

use Bitrix\Main\DB\DuplicateEntryException;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\ExpressionField;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Exception\DuplicateFeatureFlagCode;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Application\Exception\PersistenceFailure;
use Sholokhov\Featureflag\Infrastructure\Persistence\FeatureFlagMapper;
use Sholokhov\Featureflag\Infrastructure\Query\FeatureFlagQueryBuilder;
use Sholokhov\Featureflag\Infrastructure\Persistence\Orm\FeatureTable;
use Throwable;

/** Bitrix ORM adapter for the feature flag repository port. */
final class FeatureFlagRepository implements FeatureFlagRepositoryInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    /**
     * @param class-string<DataManager> $dataManager
     */
    public function __construct(
        private readonly FeatureFlagMapper $mapper,
        private readonly string $dataManager,
        private readonly FeatureFlagQueryBuilder $queryBuilder,
    ) {
    }

    public function find(FeatureFlagCriteria $criteria): iterable
    {
        $iterator = $this->queryBuilder->build($criteria)->exec();

        while ($entity = $iterator->fetchObject()) {
            yield $this->mapper->toDomain($entity);
        }
    }

    public function findOne(FeatureFlagCriteria $criteria): ?FeatureFlag
    {
        $entity = $this->queryBuilder->build($criteria)
            ->setLimit(1)
            ->exec()
            ->fetchObject();

        return $entity === null ? null : $this->mapper->toDomain($entity);
    }

    public function findByCode(string $code): ?FeatureFlag
    {
        return $this->findOne(new FeatureFlagCriteria(code: $code));
    }

    /** @return array<int, array{total: int, enabled: int}> */
    public function usageCountsByTag(): array
    {
        $result = $this->dataManager::query()
            ->setSelect([
                FeatureTable::FIELD_TAG_ID,
                new ExpressionField('TOTAL', 'COUNT(*)'),
                new ExpressionField(
                    'ENABLED',
                    "SUM(CASE WHEN %s = 'Y' THEN 1 ELSE 0 END)",
                    FeatureTable::FIELD_ENABLED,
                ),
            ])
            ->whereNotNull(FeatureTable::FIELD_TAG_ID)
            ->where(FeatureTable::FIELD_TAG_ID, '>', 0)
            ->setGroup([FeatureTable::FIELD_TAG_ID])
            ->exec();

        $counts = [];
        while ($row = $result->fetch()) {
            $tagId = (int)$row[FeatureTable::FIELD_TAG_ID];
            $counts[$tagId] = [
                'total' => (int)$row['TOTAL'],
                'enabled' => (int)$row['ENABLED'],
            ];
        }

        return $counts;
    }

    public function deleteByCode(string $code): void
    {
        $result = $this->dataManager::delete($code);

        if (!$result->isSuccess()) {
            throw new PersistenceFailure($this->formatErrors($result->getErrors()));
        }
    }

    public function create(FeatureFlag $flag): FeatureFlag
    {
        try {
            $result = $this->dataManager::add(
                $this->mapper->toPersistence($flag) + [FeatureTable::FIELD_CODE => $flag->code]
            );

            if (!$result->isSuccess()) {
                throw new PersistenceFailure($this->formatErrors($result->getErrors()));
            }

            return $this->mapper->toDomain($result->getObject());
        } catch (DuplicateEntryException $exception) {
            throw new DuplicateFeatureFlagCode($flag->code);
        } catch (PersistenceFailure $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->logger?->error('Unable to create feature flag', ['code' => $flag->code, 'exception' => $exception]);
            throw new PersistenceFailure('Unable to create feature flag', previous: $exception);
        }
    }

    public function update(FeatureFlag $flag): FeatureFlag
    {
        try {
            $result = $this->dataManager::update(
                $flag->code,
                $this->mapper->toPersistence($flag),
            );

            if (!$result->isSuccess()) {
                throw new PersistenceFailure($this->formatErrors($result->getErrors()));
            }

            return $this->mapper->toDomain($result->getObject());
        } catch (PersistenceFailure $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->logger?->error('Unable to update feature flag', ['code' => $flag->code, 'exception' => $exception]);
            throw new PersistenceFailure('Unable to update feature flag', previous: $exception);
        }
    }

    /** @param array<int, object> $errors */
    private function formatErrors(array $errors): string
    {
        $messages = array_map(
            static fn(object $error): string => method_exists($error, 'getMessage') ? $error->getMessage() : (string)$error,
            $errors,
        );

        return $messages === [] ? 'Feature flag persistence failed' : implode('; ', $messages);
    }
}
