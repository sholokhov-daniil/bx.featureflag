<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\EntitySelector\Provider;


use Bitrix\Main\GroupTable;
use Bitrix\UI\EntitySelector\Item;

/**
 * Простой provider групп пользователей без интеграций Bitrix24.
 */
class UserGroupProvider extends AbstractEntityProvider
{
    public const string ENTITY_ID = 'sholokhov.featureflag.user.group';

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
        return 'activeGroups';
    }

    /**
     * Возвращает группы по фильтру.
     *
     * @param array<string, mixed> $options
     * @return array<int, array<string, mixed>>
     */
    protected function getRecords(array $options = []): array
    {
        $parameters = [
            'select' => [
                'ID',
                'ACTIVE',
                'C_SORT',
                'IS_SYSTEM',
                'ANONYMOUS',
                'NAME',
                'DESCRIPTION',
                'STRING_ID',
            ],
            'filter' => $this->getGroupFilter($options),
            'order' => [
                'C_SORT' => 'ASC',
                'NAME' => 'ASC',
                'ID' => 'ASC',
            ],
        ];

        $limit = $options['limit'] ?? $this->getOption('limit', self::DEFAULT_LIMIT);
        if (is_int($limit) && $limit > 0) {
            $parameters['limit'] = min($limit, self::MAX_LIMIT);
        }

        /** @var \Bitrix\Main\ORM\Query\Result $result */
        $result = GroupTable::getList($parameters);
        $groups = $result->fetchAll();
        $ids = $this->prepareIds($options['ids'] ?? []);
        if (count($ids) > 1) {
            $sort = array_flip($ids);
            usort($groups, static fn(array $first, array $second): int => (
                ($sort[(int)$first['ID']] ?? PHP_INT_MAX) <=> ($sort[(int)$second['ID']] ?? PHP_INT_MAX)
            ));
        }

        return $groups;
    }

    /**
     * Формирует фильтр групп.
     *
     * @param array<string, mixed> $options
     * @return array<int|string, mixed>
     */
    private function getGroupFilter(array $options): array
    {
        $filter = [];

        $activeGroups = array_key_exists('activeGroups', $options)
            ? $options['activeGroups']
            : $this->getOption('activeGroups', true);

        if (is_bool($activeGroups)) {
            $filter['=ACTIVE'] = $activeGroups ? 'Y' : 'N';
        }

        if ($this->getOption('hideAnonymous', true)) {
            $filter['=ANONYMOUS'] = 'N';
        }

        $ids = $this->prepareIds($options['ids'] ?? []);
        if ($ids !== []) {
            $filter['=ID'] = $ids;
        }

        $search = trim((string)($options['search'] ?? ''));
        if ($search !== '') {
            $filter[] = [
                'LOGIC' => 'OR',
                '%NAME' => $search,
                '%DESCRIPTION' => $search,
                '%STRING_ID' => $search,
            ];
        }

        return $filter;
    }

    /**
     * Создаёт элементы selector'а из ORM-строк групп.
     *
     * @param array<int, array<string, mixed>> $groups
     * @return Item[]
     */
    protected function makeItems(array $groups): array
    {
        return array_map(fn(array $group): Item => $this->makeItem($group), $groups);
    }

    /**
     * Создаёт элемент selector'а из ORM-строки группы.
     *
     * @param array<string, mixed> $group
     * @return Item
     */
    private function makeItem(array $group): Item
    {
        $id = (int)($group['ID'] ?? 0);
        $name = trim((string)($group['NAME'] ?? ''));
        $stringId = trim((string)($group['STRING_ID'] ?? ''));
        $description = trim((string)($group['DESCRIPTION'] ?? ''));
        $isActive = ((string)($group['ACTIVE'] ?? 'N')) === 'Y';
        $isSystem = ((string)($group['IS_SYSTEM'] ?? 'N')) === 'Y';

        return new Item([
            'id' => $id,
            'entityId' => static::ENTITY_ID,
            'entityType' => $isActive ? 'group' : 'inactive',
            'title' => $name !== '' ? $name : sprintf('Группа #%d', $id),
            'subtitle' => $stringId !== '' ? $stringId : $description,
            'tabs' => static::ENTITY_ID,
            'customData' => [
                'id' => $id,
                'name' => $name,
                'description' => $description,
                'stringId' => $stringId,
                'sort' => (int)($group['C_SORT'] ?? 0),
                'active' => $isActive,
                'system' => $isSystem,
            ],
        ]);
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
            'activeGroups' => true,
            'fillDialog' => true,
            'hideAnonymous' => true,
            'limit' => self::DEFAULT_LIMIT,
            'searchLimit' => self::MAX_LIMIT,
        ];

        foreach (['activeGroups', 'fillDialog', 'hideAnonymous'] as $option) {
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
