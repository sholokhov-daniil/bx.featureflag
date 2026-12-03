<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\EntitySelector\Provider;

use Bitrix\Main\DI\ServiceLocator;
use Bitrix\UI\EntitySelector\BaseProvider;
use Bitrix\UI\EntitySelector\Dialog;
use Bitrix\UI\EntitySelector\SearchQuery;
use Sholokhov\Featureflag\Application\Port\ModulePermissionInterface;

abstract class AbstractEntityProvider extends BaseProvider
{
    protected const int DEFAULT_LIMIT = 50;
    protected const int MAX_LIMIT = 100;

    abstract protected function activeOption(): string;
    /** @param array<string, mixed> $options
     * @return array<int, array<string, mixed>> */
    abstract protected function getRecords(array $options = []): array;
    /** @param array<int, array<string, mixed>> $records
     * @return array<int, \Bitrix\UI\EntitySelector\Item> */
    abstract protected function makeItems(array $records): array;

    public function isAvailable(): bool
    {
        return ServiceLocator::getInstance()->get(ModulePermissionInterface::class)->canRead();
    }

    /** @param array<mixed> $ids
     * @return array<int, \Bitrix\UI\EntitySelector\Item> */
    public function getItems(array $ids): array
    {
        $ids = $this->prepareIds($ids);
        if ($ids === []) {
            return [];
        }

        return $this->makeItems($this->getRecords([
            'ids' => $ids,
            $this->activeOption() => null,
            'limit' => null,
        ]));
    }

    /** @param array<mixed> $ids
     * @return array<int, \Bitrix\UI\EntitySelector\Item> */
    public function getSelectedItems(array $ids): array
    {
        return $this->getItems($ids);
    }

    public function fillDialog(Dialog $dialog): void
    {
        if (!$this->getOption('fillDialog', true)) {
            return;
        }

        $dialog->loadPreselectedItems();
        foreach ($dialog->getItemCollection() as $item) {
            $dialog->addRecentItem($item);
        }

        $dialog->addRecentItems($this->makeItems($this->getRecords([
            $this->activeOption() => true,
            'limit' => $this->getOption('limit', self::DEFAULT_LIMIT),
        ])));
    }

    public function doSearch(SearchQuery $searchQuery, Dialog $dialog): void
    {
        $query = trim($searchQuery->getQuery());
        if ($query === '') {
            return;
        }

        $limit = $this->getOption('searchLimit', self::MAX_LIMIT);
        $records = $this->getRecords([
            $this->activeOption() => true,
            'search' => $query,
            'limit' => $limit,
        ]);
        if (count($records) >= $limit) {
            $searchQuery->setCacheable(false);
        }

        $dialog->addItems($this->makeItems($records));
    }

    /** @return list<int> */
    protected function prepareIds(mixed $items): array
    {
        $ids = [];
        foreach (is_array($items) ? $items : [$items] as $item) {
            $id = (int)$item;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }
}
