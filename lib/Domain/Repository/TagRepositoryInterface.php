<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Repository;

use Sholokhov\Featureflag\Domain\Entity\Tag;
use Sholokhov\Featureflag\Domain\Repository\Criteria\TagCriteria;
/**
 * Контракт репозитория тегов фича-флагов
 *
 * Определяет операции получения, сохранения и удаления
 * доменных сущностей тегов
 */
interface TagRepositoryInterface
{
    /**
     * Возвращает список тегов фича-флагов
     *
     * @param TagCriteria $criteria
     *
     * @return iterable<Tag>
     */
    public function find(TagCriteria $criteria): iterable;

    /**
     * Возвращает первый найденный тег
     *
     * @param TagCriteria $criteria
     *
     * @return Tag|null
     */
    public function findOne(TagCriteria $criteria): ?Tag;

    /**
     * Finds a tag by its identifier.
     */
    public function findById(int $id): ?Tag;

    /**
     * Возвращает теги с указанными идентификаторами.
     *
     * @param list<int> $ids
     * @return iterable<Tag>
     */
    public function findByIds(array $ids): iterable;

    /**
     * Производит создание нового тега фича-флага
     *
     * @param Tag $tag
     *
     * @return Tag
     */
    public function create(Tag $tag): Tag;

    /**
     * Обновляет существующую информацию тега
     *
     * @param Tag $tag
     *
     * @return Tag
     */
    public function update(Tag $tag): Tag;

    /**
     * Удаление тега по его идентификатору
     *
     * @param int $id
     *
     * @return void
     */
    public function delete(int $id): void;
}
