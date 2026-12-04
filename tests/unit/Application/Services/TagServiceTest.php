<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Application\Services;

use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Application\Port\TransactionManagerInterface;
use Sholokhov\Featureflag\Application\Services\TagService;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Entity\Tag;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;

final class TagServiceTest extends TestCase
{
    public function testUsageCountsGroupTotalAndEnabledFlagsByTag(): void
    {
        $features = $this->createMock(FeatureFlagRepositoryInterface::class);
        $features->expects(self::never())->method('find');
        $features->expects(self::once())
            ->method('usageCountsByTag')
            ->willReturn([
                3 => ['total' => 2, 'enabled' => 1],
                8 => ['total' => 1, 'enabled' => 1],
            ]);
        $service = new TagService(
            $this->createStub(TagRepositoryInterface::class),
            $features,
            $this->createStub(TransactionManagerInterface::class),
        );

        self::assertSame([
            3 => ['total' => 2, 'enabled' => 1],
            8 => ['total' => 1, 'enabled' => 1],
        ], $service->usageCounts());
    }

    public function testDeleteClearsTagReferencesBeforeRemovingTag(): void
    {
        $tag = new Tag('Interface', id: 7);
        $tagRepository = $this->createMock(TagRepositoryInterface::class);
        $tagRepository->expects(self::once())->method('findById')->with(7)->willReturn($tag);
        $tagRepository->expects(self::once())->method('delete')->with(7);

        $flag = new FeatureFlag('interface.flag', 'Interface', '', true, tagId: 7);
        $featureRepository = $this->createMock(FeatureFlagRepositoryInterface::class);
        $featureRepository->expects(self::once())->method('find')->willReturnCallback(
            static function (FeatureFlagCriteria $criteria) use ($flag): iterable {
                TestCase::assertSame(7, $criteria->tagId);
                return [$flag];
            },
        );
        $featureRepository->expects(self::once())->method('update')->willReturnCallback(
            static function (FeatureFlag $updated) use ($flag): FeatureFlag {
                TestCase::assertSame($flag, $updated);
                TestCase::assertNull($updated->tagId);
                return $updated;
            },
        );

        $transaction = $this->createMock(TransactionManagerInterface::class);
        $transaction->expects(self::once())->method('run')->willReturnCallback(
            static fn(callable $operation): mixed => $operation(),
        );

        $service = new TagService($tagRepository, $featureRepository, $transaction);
        $service->delete(7);
    }
}
