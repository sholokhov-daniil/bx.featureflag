<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Repository;

use Bitrix\Main\DB\DuplicateEntryException;
use Bitrix\Main\ORM\Data\DataManager;
use Psr\Log\LoggerAwareTrait;
use Sholokhov\Featureflag\Domain\Entity\Tag;
use Sholokhov\Featureflag\Domain\Exception\DuplicateTagName;
use Sholokhov\Featureflag\Domain\Repository\Criteria\TagCriteria;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;
use Sholokhov\Featureflag\Application\Exception\PersistenceFailure;
use Sholokhov\Featureflag\Infrastructure\Persistence\TagMapper;
use Sholokhov\Featureflag\Infrastructure\Query\TagQueryBuilder;
use Throwable;

/** Bitrix ORM adapter for the tag repository port. */
final class TagRepository implements TagRepositoryInterface
{
    use LoggerAwareTrait;

    /**
     * @param class-string<DataManager> $dataManager
     */
    public function __construct(
        private readonly string $dataManager,
        private readonly TagQueryBuilder $queryBuilder,
        private readonly TagMapper $mapper,
    ) {
    }

    public function find(TagCriteria $criteria): iterable
    {
        $iterator = $this->queryBuilder->build($criteria)->exec();

        while ($entity = $iterator->fetchObject()) {
            yield $this->mapper->toDomain($entity);
        }
    }

    public function findOne(TagCriteria $criteria): ?Tag
    {
        $entity = $this->queryBuilder->build($criteria)
            ->setLimit(1)
            ->exec()
            ->fetchObject();

        return $entity === null ? null : $this->mapper->toDomain($entity);
    }

    public function findById(int $id): ?Tag
    {
        return $this->findOne(new TagCriteria(id: $id));
    }

    public function findByIds(array $ids): iterable
    {
        $ids = array_values(array_unique($ids));

        return $ids === [] ? [] : $this->find(new TagCriteria(ids: $ids));
    }

    public function create(Tag $tag): Tag
    {
        try {
            $result = $this->dataManager::add($this->mapper->toPersistence($tag));

            if (!$result->isSuccess()) {
                throw new PersistenceFailure($this->formatErrors($result->getErrors()));
            }

            return $this->mapper->toDomain($result->getObject());
        } catch (DuplicateEntryException $exception) {
            throw new DuplicateTagName($tag->getName());
        } catch (PersistenceFailure $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->logger?->error('Unable to create feature flag tag', ['name' => $tag->getName(), 'exception' => $exception]);
            throw new PersistenceFailure('Unable to create tag', previous: $exception);
        }
    }

    public function update(Tag $tag): Tag
    {
        try {
            $result = $this->dataManager::update($tag->getId(), $this->mapper->toPersistence($tag));

            if (!$result->isSuccess()) {
                throw new PersistenceFailure($this->formatErrors($result->getErrors()));
            }

            return $this->mapper->toDomain($result->getObject());
        } catch (DuplicateEntryException $exception) {
            throw new DuplicateTagName($tag->getName());
        } catch (PersistenceFailure $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            $this->logger?->error('Unable to update feature flag tag', ['id' => $tag->getId(), 'exception' => $exception]);
            throw new PersistenceFailure('Unable to update tag', previous: $exception);
        }
    }

    public function delete(int $id): void
    {
        try {
            $result = $this->dataManager::delete($id);

            if (!$result->isSuccess()) {
                throw new PersistenceFailure($this->formatErrors($result->getErrors()));
            }
        } catch (PersistenceFailure $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new PersistenceFailure('Unable to delete tag', previous: $exception);
        }
    }

    /** @param array<int, object> $errors */
    private function formatErrors(array $errors): string
    {
        $messages = array_map(
            static fn(object $error): string => method_exists($error, 'getMessage') ? $error->getMessage() : (string)$error,
            $errors,
        );

        return $messages === [] ? 'Tag persistence failed' : implode('; ', $messages);
    }
}
