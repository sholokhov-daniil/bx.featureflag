<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Repository\Criteria;

/**
 * Варианты сортировки фича-флагов при поиске.
 *
 * Определяет порядок сортировки доменных сущностей
 * независимо от механизма хранения данных.
 */
enum FeatureFlagSort
{
    /** По дате создания: сначала старые. */
    case CreatedAtAsc;

    /** По дате создания: сначала новые. */
    case CreatedAtDesc;

    /** По названию: от А до Я. */
    case NameAsc;

    /** По названию: от Я до А. */
    case NameDesc;

    /**
     * По дате создания (сначала новые),
     * затем по названию (от А до Я).
     */
    case CreatedAtDescNameAsc;
}