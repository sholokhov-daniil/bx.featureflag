<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Presentation\Facade;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sholokhov\Featureflag\Application\Port\TransactionManagerInterface;
use Sholokhov\Featureflag\Application\Services\TagService;
use Sholokhov\Featureflag\Domain\Entity\Tag as TagEntity;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
use Sholokhov\Featureflag\Domain\Repository\Criteria\TagCriteria;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;
use Sholokhov\Featureflag\Presentation\Facade\Tag;
use Sholokhov\Featureflag\Presentation\Facade\TagInterface;
use Sholokhov\Featureflag\Infrastructure\DI\Factory\TagFactory;

final class TagTest extends TestCase
{
    public function testPublicFactoryReturnsContract(): void
    {
        self::assertInstanceOf(TagInterface::class, TagFactory::get());
    }

    public function testListAndGetReturnTagsAndRespectPagination(): void
    {
        $tag = new TagEntity('CRM', id: 7);
        $repository = $this->createStub(TagRepositoryInterface::class);
        $repository->method('find')->willReturnCallback(static function (TagCriteria $criteria) use ($tag): iterable {
            if ($criteria->id !== null) {
                return $criteria->id === 7 ? [$tag] : [];
            }
            TestCase::assertSame(10, $criteria->limit);
            TestCase::assertSame(20, $criteria->offset);
            return [$tag];
        });
        $facade = $this->facade($repository);

        self::assertSame([$tag], $facade->list(10, 20)->getData()['tags']);
        self::assertSame($tag, $facade->get(7)->getData()['tag']);
        self::assertNull($facade->get(8)->getData()['tag']);
        self::assertFalse($facade->list(0)->isSuccess());
    }

    public function testCreateAndRenameReturnSavedTags(): void
    {
        $saved = new TagEntity('CRM', id: 7);
        $repository = $this->createStub(TagRepositoryInterface::class);
        $repository->method('findOne')->willReturn(null);
        $repository->method('findById')->willReturn(new TagEntity('Old', id: 7));
        $repository->method('create')->willReturnCallback(static function (TagEntity $tag) use ($saved): TagEntity {
            TestCase::assertSame('CRM', $tag->getName());
            return $saved;
        });
        $repository->method('update')->willReturnCallback(static function (TagEntity $tag): TagEntity {
            TestCase::assertSame('New', $tag->getName());
            return $tag;
        });
        $facade = $this->facade($repository);

        self::assertSame($saved, $facade->create(' CRM ')->getData()['tag']);
        self::assertSame('New', $facade->rename(7, ' New ')->getData()['tag']->getName());
        self::assertFalse($facade->create(' ')->isSuccess());
        self::assertFalse($facade->rename(8, ' ')->isSuccess());
    }

    public function testDeleteUsesServiceAndReturnsId(): void
    {
        $repository = $this->createMock(TagRepositoryInterface::class);
        $repository->method('findById')->willReturn(new TagEntity('CRM', id: 7));
        $repository->expects(self::once())->method('delete')->with(7);
        $transaction = $this->createStub(TransactionManagerInterface::class);
        $transaction->method('run')->willReturnCallback(static fn(callable $action) => $action());
        $feature = new FeatureFlag('crm.flag', 'CRM flag', '', true, tagId: 7);
        $features = $this->createMock(FeatureFlagRepositoryInterface::class);
        $features->expects(self::once())->method('find')->willReturnCallback(
            static function (FeatureFlagCriteria $criteria) use ($feature): iterable {
                TestCase::assertSame(7, $criteria->tagId);
                return [$feature];
            }
        );
        $features->expects(self::once())->method('update')->willReturnCallback(
            static function (FeatureFlag $updated) use ($feature): FeatureFlag {
                TestCase::assertSame($feature, $updated);
                TestCase::assertNull($updated->tagId);
                return $updated;
            }
        );
        $facade = new Tag(new TagService($repository, $features, $transaction));

        $result = $facade->delete(7);
        self::assertTrue($result->isSuccess());
        self::assertSame(7, $result->getData()['id']);
    }

    public function testFailuresAreReturnedForDuplicateMissingAndStorageErrors(): void
    {
        $repository = $this->createStub(TagRepositoryInterface::class);
        $repository->method('findOne')->willReturn(new TagEntity('CRM', id: 7));
        $repository->method('findById')->willReturn(null);
        $repository->method('find')->willThrowException(new RuntimeException('Storage unavailable'));
        $facade = $this->facade($repository);

        self::assertFalse($facade->create('CRM')->isSuccess());
        self::assertFalse($facade->rename(99, 'New')->isSuccess());
        self::assertFalse($facade->delete(99)->isSuccess());
        self::assertSame(['Storage unavailable'], $facade->list()->getErrorMessages());
        self::assertSame(['Storage unavailable'], $facade->get(1)->getErrorMessages());
    }

    private function facade(TagRepositoryInterface $repository): Tag
    {
        return new Tag(new TagService(
            $repository,
            $this->createStub(FeatureFlagRepositoryInterface::class),
            $this->createStub(TransactionManagerInterface::class),
        ));
    }
}
