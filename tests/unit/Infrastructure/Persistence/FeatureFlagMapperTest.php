<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Infrastructure\Persistence;

use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Domain\Collection\UserCollection;
use Sholokhov\Featureflag\Domain\Entity\Tag;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Repository\UserRepositoryInterface;
use Sholokhov\Featureflag\Infrastructure\Persistence\FeatureFlagMapper;
use Sholokhov\Featureflag\Infrastructure\Persistence\Orm\FeatureTable;
use Sholokhov\Featureflag\Presentation\Http\Query\FeatureFlagPresenter;

final class FeatureFlagMapperTest extends TestCase
{
    public function testStoredZeroTagIsPresentedAsNoTagAlongsideValidTags(): void
    {
        $mapper = new FeatureFlagMapper();
        /** @var \Bitrix\Main\ORM\Objectify\EntityObject $withoutTag */
        $withoutTag = FeatureTable::createObject();
        $withoutTag->set(FeatureTable::FIELD_CODE, 'without-tag');
        $withoutTag->set(FeatureTable::FIELD_TAG_ID, 0);
        /** @var \Bitrix\Main\ORM\Objectify\EntityObject $withTag */
        $withTag = FeatureTable::createObject();
        $withTag->set(FeatureTable::FIELD_CODE, 'with-tag');
        $withTag->set(FeatureTable::FIELD_TAG_ID, 7);

        $tags = $this->createMock(TagRepositoryInterface::class);
        $tags->expects(self::once())->method('findByIds')->with([7])->willReturn([
            new Tag('Tag', id: 7, color: '#3974cf'),
        ]);
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findByIds')->willReturn(new UserCollection());

        $items = (new FeatureFlagPresenter($tags, $users))->present([
            $mapper->toDomain($withoutTag),
            $mapper->toDomain($withTag),
        ]);

        self::assertNull($items[0]['tagId']);
        self::assertNull($items[0]['tag']);
        self::assertSame(7, $items[1]['tagId']);
        self::assertSame(['id' => 7, 'name' => 'Tag', 'color' => '#3974cf'], $items[1]['tag']);
    }
}
