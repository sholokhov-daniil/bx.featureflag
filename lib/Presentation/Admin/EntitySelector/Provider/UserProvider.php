<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\EntitySelector\Provider;


use Bitrix\Main\UserTable;
use Bitrix\UI\EntitySelector\Item;

/**
 * Простой provider пользователей без интеграций Bitrix24.
 */
class UserProvider extends AbstractEntityProvider
{
    public const string ENTITY_ID = 'sholokhov.featureflag.user';

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(array $options = [])
    {
        parent::__construct();
        $this->prepareOptions($options);
    }

    protected function activeOption(): string
    {
        return 'activeUsers';
    }

    /**
     * Возвращает пользователей по фильтру.
     *
     * @param array<string, mixed> $options
     * @return array<int, array<string, mixed>>
     */
    protected function getRecords(array $options = []): array
    {
        $filter = $this->getUserFilter($options);

        $parameters = [
            'select' => [
                'ID',
                'ACTIVE',
                'NAME',
                'LAST_NAME',
                'SECOND_NAME',
                'LOGIN',
                'EMAIL',
                'PERSONAL_PHOTO',
                'WORK_POSITION',
            ],
            'filter' => $filter,
            'order' => [
                'LAST_NAME' => 'ASC',
                'NAME' => 'ASC',
                'ID' => 'ASC',
            ],
        ];

        $limit = $options['limit'] ?? $this->getOption('limit', self::DEFAULT_LIMIT);
        if (is_int($limit) && $limit > 0) {
            $parameters['limit'] = min($limit, self::MAX_LIMIT);
        }

        /** @var \Bitrix\Main\ORM\Query\Result $result */
        $result = UserTable::getList($parameters);
        $users = $result->fetchAll();
        $ids = $this->prepareIds($options['ids'] ?? []);
        if (count($ids) > 1) {
            $sort = array_flip($ids);
            usort($users, static fn(array $first, array $second): int => (
                ($sort[(int)$first['ID']] ?? PHP_INT_MAX) <=> ($sort[(int)$second['ID']] ?? PHP_INT_MAX)
            ));
        }

        return $users;
    }

    /**
     * Формирует фильтр пользователей.
     *
     * @param array<string, mixed> $options
     * @return array<int|string, mixed>
     */
    private function getUserFilter(array $options): array
    {
        $filter = [];

        $activeUsers = array_key_exists('activeUsers', $options)
            ? $options['activeUsers']
            : $this->getOption('activeUsers', true);

        if (is_bool($activeUsers)) {
            $filter['=ACTIVE'] = $activeUsers ? 'Y' : 'N';
        }

        $ids = $this->prepareIds($options['ids'] ?? []);
        if ($ids !== []) {
            $filter['=ID'] = $ids;
        }

        if ($this->getOption('onlyWithEmail', false)) {
            $filter['!EMAIL'] = false;
        }

        $search = trim((string)($options['search'] ?? ''));
        if ($search !== '') {
            $filter[] = [
                'LOGIC' => 'OR',
                '%NAME' => $search,
                '%LAST_NAME' => $search,
                '%SECOND_NAME' => $search,
                '%LOGIN' => $search,
                '%EMAIL' => $search,
            ];
        }

        return $filter;
    }

    /**
     * Создаёт элементы selector'а из ORM-строк пользователей.
     *
     * @param array<int, array<string, mixed>> $users
     * @return Item[]
     */
    protected function makeItems(array $users): array
    {
        return array_map(fn(array $user): Item => $this->makeItem($user), $users);
    }

    /**
     * Создаёт элемент selector'а из ORM-строки пользователя.
     *
     * @param array<string, mixed> $user
     * @return Item
     */
    private function makeItem(array $user): Item
    {
        $id = (int)($user['ID'] ?? 0);
        $title = $this->formatUserName($user);
        $email = trim((string)($user['EMAIL'] ?? ''));
        $position = trim((string)($user['WORK_POSITION'] ?? ''));

        return new Item([
            'id' => $id,
            'entityId' => static::ENTITY_ID,
            'entityType' => ((string)($user['ACTIVE'] ?? 'N')) === 'Y' ? 'user' : 'inactive',
            'title' => $title,
            'subtitle' => $position !== '' ? $position : $email,
            'avatar' => $this->makeUserAvatar((int)($user['PERSONAL_PHOTO'] ?? 0)),
            'tabs' => static::ENTITY_ID,
            'customData' => [
                'id' => $id,
                'name' => (string)($user['NAME'] ?? ''),
                'lastName' => (string)($user['LAST_NAME'] ?? ''),
                'secondName' => (string)($user['SECOND_NAME'] ?? ''),
                'login' => (string)($user['LOGIN'] ?? ''),
                'email' => $email,
                'position' => $position,
            ],
        ]);
    }

    /**
     * Форматирует имя пользователя.
     *
     * @param array<string, mixed> $user
     * @return string
     */
    private function formatUserName(array $user): string
    {
        $title = \CUser::FormatName(
            \CSite::GetNameFormat(false),
            [
                'NAME' => (string)($user['NAME'] ?? ''),
                'LAST_NAME' => (string)($user['LAST_NAME'] ?? ''),
                'SECOND_NAME' => (string)($user['SECOND_NAME'] ?? ''),
                'LOGIN' => (string)($user['LOGIN'] ?? ''),
                'EMAIL' => (string)($user['EMAIL'] ?? ''),
            ],
            true,
            false,
        );

        return $title !== '' ? $title : sprintf('Пользователь #%d', (int)($user['ID'] ?? 0));
    }

    /**
     * Создаёт путь к аватару пользователя.
     *
     * @param int $fileId ID файла аватара.
     * @return string|null
     */
    private function makeUserAvatar(int $fileId): ?string
    {
        if ($fileId <= 0) {
            return null;
        }

        $avatar = \CFile::ResizeImageGet(
            $fileId,
            ['width' => 100, 'height' => 100],
            BX_RESIZE_IMAGE_EXACT,
            false,
        );

        return is_array($avatar) && !empty($avatar['src']) ? (string)$avatar['src'] : null;
    }

    /**
     * Подготавливает options provider'а.
     *
     * @param array<string, mixed> $options
     * @return void
     */
    private function prepareOptions(array $options): void
    {
        $this->options = [
            'activeUsers' => true,
            'fillDialog' => true,
            'limit' => self::DEFAULT_LIMIT,
            'onlyWithEmail' => false,
            'searchLimit' => self::MAX_LIMIT,
        ];

        foreach (['activeUsers', 'fillDialog', 'onlyWithEmail'] as $option) {
            if (isset($options[$option]) && is_bool($options[$option])) {
                $this->options[$option] = $options[$option];
            }
        }

        foreach (['limit', 'searchLimit'] as $option) {
            if (isset($options[$option]) && is_int($options[$option]) && $options[$option] > 0) {
                $this->options[$option] = min($options[$option], self::MAX_LIMIT);
            }
        }
    }
}
