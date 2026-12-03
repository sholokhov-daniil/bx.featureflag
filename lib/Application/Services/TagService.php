<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Services;

use Sholokhov\Featureflag\Application\Port\TransactionManagerInterface;
use Sholokhov\Featureflag\Domain\Entity\Tag;
use Sholokhov\Featureflag\Domain\Exception\DuplicateTagName;
use Sholokhov\Featureflag\Domain\Exception\EntityNotFound;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
use Sholokhov\Featureflag\Domain\Repository\Criteria\TagCriteria;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;

final readonly class TagService
{
    public function __construct(
        private TagRepositoryInterface $tagRepository,
        private FeatureFlagRepositoryInterface $featureFlagRepository,
        private TransactionManagerInterface $transactionManager,
    ) {
    }

    /** @return iterable<Tag> */
    public function list(?TagCriteria $criteria = null): iterable
    {
        return $this->tagRepository->find($criteria ?? new TagCriteria());
    }

    public function create(Tag $tag): Tag
    {
        $existing = $this->tagRepository->findOne(new TagCriteria(name: $tag->getName()));
        if ($existing !== null) {
            throw new DuplicateTagName($tag->getName());
        }

        return $this->tagRepository->create($tag);
    }

    public function createNamed(string $name): Tag
    {
        return $this->create(new Tag(name: trim($name)));
    }

    public function update(Tag $tag): Tag
    {
        $existing = $tag->getId() > 0 ? $this->tagRepository->findById($tag->getId()) : null;
        if ($existing === null) {
            throw new EntityNotFound(sprintf('Tag "%d" was not found', $tag->getId()));
        }

        return $this->saveUpdatedTag($tag);
    }

    public function rename(int $id, string $name): Tag
    {
        $tag = $this->tagRepository->findById($id)
            ?? throw new EntityNotFound(sprintf('Tag "%d" was not found', $id));
        $previousName = $tag->getName();
        $tag->rename($name);

        if ($previousName === $tag->getName()) {
            return $tag;
        }

        return $this->saveUpdatedTag($tag);
    }

    private function saveUpdatedTag(Tag $tag): Tag
    {
        $existing = $this->tagRepository->findOne(new TagCriteria(name: $tag->getName()));
        if ($existing !== null && $existing->getId() !== $tag->getId()) {
            throw new DuplicateTagName($tag->getName());
        }

        return $this->tagRepository->update($tag);
    }

    public function delete(int $id): void
    {
        $tag = $this->tagRepository->findById($id)
            ?? throw new EntityNotFound(sprintf('Tag "%d" was not found', $id));

        $this->transactionManager->run(function () use ($tag): void {
            foreach ($this->featureFlagRepository->find(new FeatureFlagCriteria(tagId: $tag->getId())) as $feature) {
                $feature->tagId = null;
                $this->featureFlagRepository->update($feature);
            }

            $this->tagRepository->delete($tag->getId());
        });
    }
}
