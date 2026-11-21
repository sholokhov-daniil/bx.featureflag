<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\Persistence;

/**
 * Поля хранения фича-флагов.
 *
 * Определяет доступные поля ORM-сущности фича-флагов
 * и их символьные идентификаторы.
 */
enum FeatureFlagFields: string
{
    /** Символьный код фича-флага (первичный ключ). */
    case Code = 'CODE';

    /** Признак активности фича-флага. */
    case Enabled = 'ENABLED';

    /** Название фича-флага. */
    case Name = 'NAME';

    /** Описание фича-флага. */
    case Description = 'DESCRIPTION';

    /** Идентификатор связанного тега. */
    case TagId = 'TAG_ID';

    /** JSON-конфигурация стратегий доступа. */
    case Strategies = 'STRATEGIES';

    /** Дата создания записи. */
    case DateCreate = 'DATE_CREATE';

    /** Дата последнего обновления записи. */
    case DateUpdate = 'DATE_UPDATE';

    /** Идентификатор пользователя, создавшего запись. */
    case CreatedBy = 'CREATED_BY';

    /** Идентификатор пользователя, обновившего запись. */
    case UpdatedBy = 'UPDATED_BY';

    /** Плановая дата удаления фича-флага. */
    case RemovePlannedAt = 'REMOVE_PLANNED_AT';
}
