<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Repository;

use Bitrix\Main\DB\DuplicateEntryException;
use Bitrix\Main\ORM\Data\DataManager;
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
                $this->mapper->toPersistence($flag) + [FeatureTable::FIELD_CODE => $flag->getCode()]
            );

            if (!$result->isSuccess()) {
                throw new PersistenceFailure($this->formatErrors($result->getErrors()));
            }

            return $this->mapper->toDomain($result->getObject());
        } catch (DuplicateEntryException $exception) {
            throw new DuplicateFeatureFlagCode($flag->getCode());
        } catch (PersistenceFailure $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->logger?->error('Unable to create feature flag', ['code' => $flag->getCode(), 'exception' => $exception]);
            throw new PersistenceFailure('Unable to create feature flag', previous: $exception);
        }
    }

    public function update(FeatureFlag $flag): FeatureFlag
    {
        try {
            $result = $this->dataManager::update(
                $flag->getCode(),
                $this->mapper->toPersistence($flag),
            );

            if (!$result->isSuccess()) {
                throw new PersistenceFailure($this->formatErrors($result->getErrors()));
            }

            return $this->mapper->toDomain($result->getObject());
        } catch (PersistenceFailure $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->logger?->error('Unable to update feature flag', ['code' => $flag->getCode(), 'exception' => $exception]);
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
