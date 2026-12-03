<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Port;

use Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\EvaluateFeatureFlag;
use Sholokhov\Featureflag\Presentation\Facade\Feature;
use Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagFactory;

/**
 * Предоставляет зависимости публичного фасада по мере выполнения операций.
 *
 * Feature использует этот контракт, не зная способа сборки сервисов. Реализация
 * может получать готовые сервисы из контейнера или создавать их самостоятельно.
 * Ошибки получения сервисов передаются в Feature и обрабатываются по контракту
 * соответствующей операции: false для проверки, Result с ошибками для записи.
 */
interface FeatureServiceFactoryInterface
{
    /**
     * Возвращает сценарий проверки доступности флага для текущего контекста.
     *
     * @return EvaluateFeatureFlag
     */
    public function getEvaluator(): EvaluateFeatureFlag;

    /**
     * Возвращает фабрику валидации и преобразования входных данных в сущность.
     *
     * @return FeatureFlagFactory
     */
    public function getInputFactory(): FeatureFlagFactory;

    /**
     * Возвращает сценарий создания флага с настроенными зависимостями.
     *
     * @return CreateFeatureFlag
     */
    public function getCreator(): CreateFeatureFlag;

    /**
     * Возвращает сценарий удаления флага с настроенными зависимостями.
     *
     * @return DeleteFeatureFlag
     */
    public function getDeleter(): DeleteFeatureFlag;
}
