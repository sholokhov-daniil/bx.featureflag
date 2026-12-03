<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Repository;

use Bitrix\Main\UserTable;
use Sholokhov\Featureflag\Domain\Collection\UserCollection;
use Sholokhov\Featureflag\Domain\Entity\User;
use Sholokhov\Featureflag\Domain\Repository\UserRepositoryInterface;

/** Bitrix ORM adapter for the user repository. */
final class UserRepository implements UserRepositoryInterface
{
    public function findByIds(array $ids): UserCollection
    {
        $ids = array_filter($ids);

        if ($ids === []) {
            return new UserCollection();
        }

        /** @var \Bitrix\Main\ORM\Query\Result $result */
        $result = UserTable::getList([
            'filter' => ['@ID' => $ids],
            'select' => ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME', 'LOGIN'],
        ]);

        $users = [];
        while ($row = $result->fetch()) {
            $users[] = new User(
                id: (int)$row['ID'],
                name: (string)$row['NAME'],
                lastName: (string)$row['LAST_NAME'],
                secondName: (string)$row['SECOND_NAME'],
                login: (string)$row['LOGIN'],
            );
        }

        return new UserCollection($users);
    }
}
