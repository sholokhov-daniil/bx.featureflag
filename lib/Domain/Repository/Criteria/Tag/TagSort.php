<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Repository\Criteria\Tag;

/**
 * Вариант сортировки тегов фича-флага при поиске.
 *
 * Определяет порядок сортировки доменных сущностей
 * независимо от механизма хранения данных.
 */
enum TagSort
{
    /**
     * По сортировке (по возрастанию)
     * По названию (от А до Я)
     * По идентификатору (по возрастанию)
     */
    case SortAscNameAscIdAsc;
}
