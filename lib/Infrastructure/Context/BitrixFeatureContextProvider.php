<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Context;

use Bitrix\Main\Context;
use Sholokhov\Featureflag\Application\Port\FeatureContextProviderInterface;
use Sholokhov\Featureflag\Domain\ValueObject\FeatureContext;
use Throwable;

final class BitrixFeatureContextProvider implements FeatureContextProviderInterface
{
    public function current(): FeatureContext
    {
        $ipAddress = $this->currentIpAddress();
        [$userId, $groupIds, $isAdmin] = $this->currentUser();

        return new FeatureContext(
            ipAddress: $ipAddress,
            userId: $userId,
            userGroupIds: $groupIds,
            siteId: defined('SITE_ID') ? (string)SITE_ID : null,
            isAdmin: $isAdmin,
        );
    }

    private function currentIpAddress(): ?string
    {
        try {
            $request = Context::getCurrent()->getRequest();
            if (method_exists($request, 'getRemoteAddress')) {
                $address = trim((string)$request->getRemoteAddress());
                return $address === '' ? null : $address;
            }
        } catch (Throwable) {
        }

        $address = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));

        return $address === '' ? null : $address;
    }

    /** @return array{int, list<int>, bool} */
    private function currentUser(): array
    {
        global $USER;

        if (!is_object($USER)) {
            return [0, [], false];
        }

        $userId = method_exists($USER, 'GetID') ? (int)$USER->GetID() : 0;
        $isAdmin = method_exists($USER, 'IsAdmin') && (bool)$USER->IsAdmin();
        $groupIds = [];

        if (method_exists($USER, 'GetUserGroupArray')) {
            $groupIds = (array)$USER->GetUserGroupArray();
        } elseif ($userId > 0 && class_exists('CUser')) {
            $groupIds = \CUser::GetUserGroup($userId);
        }

        $groupIds = array_values(array_unique(array_filter(
            array_map(static fn(mixed $id): int => (int)$id, $groupIds),
            static fn(int $id): bool => $id > 0,
        )));

        return [$userId, $groupIds, $isAdmin];
    }
}
