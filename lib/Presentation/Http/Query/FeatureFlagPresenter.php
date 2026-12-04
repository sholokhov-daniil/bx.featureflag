<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Query;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Entity\TagColor;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Repository\UserRepositoryInterface;
use Sholokhov\Featureflag\Presentation\Http\Response\Feature\FeatureResponse;

/** Adds tag and creator labels required by the admin response. */
final class FeatureFlagPresenter
{
    public function __construct(
        private readonly TagRepositoryInterface $tags,
        private readonly UserRepositoryInterface $users,
    ) {
    }

    /** @param iterable<FeatureFlag> $iterator
     * @return list<array<string, mixed>> */
    public function present(iterable $iterator): array
    {
        $features = [];
        $userIds = [];
        $tagIds = [];

        foreach ($iterator as $feature) {
            $features[] = $feature;

            if ($feature->createdBy !== null) {
                $userIds[] = $feature->createdBy;
            }

            if ($feature->tagId !== null) {
                $tagIds[] = $feature->tagId;
            }
        }

        if ($features === []) {
            return [];
        }

        $userCollection = $this->users->findByIds($userIds);

        $tags = [];
        foreach ($this->tags->findByIds(array_values(array_unique($tagIds))) as $tag) {
            $tags[$tag->getId()] = [
                'name' => $tag->getName(),
                'color' => $tag->getColor(),
            ];
        }

        $items = [];
        foreach ($features as $feature) {
            $userId = $feature->createdBy ?? 0;
            $user = $userCollection->getById($userId);
            $title = $user === null
                ? ''
                : sprintf('[%d] %s', $userId, $user->displayName() ?: ($user->login ?: (string)$userId));
            $tagId = $feature->tagId;
            $items[] = FeatureResponse::fromEntity($feature)->toArray() + [
                'tag' => $tagId === null ? null : [
                    'id' => $tagId,
                    'name' => $tags[$tagId]['name'] ?? '',
                    'color' => $tags[$tagId]['color'] ?? TagColor::Gray->value,
                ],
                'createdAt' => $feature->dateCreate?->format('d.m.Y H:i:s') ?? '',
                'updatedAt' => $feature->dateUpdate?->format('d.m.Y H:i:s') ?? '',
                'createdBy' => [
                    'id' => $userId,
                    'title' => $title,
                    'url' => $userId > 0 ? '/bitrix/admin/user_edit.php?lang=' . rawurlencode((string)LANGUAGE_ID) . '&ID=' . $userId : '',
                ],
            ];
        }

        return $items;
    }
}
