<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Entity;

use DateTimeImmutable;
use Sholokhov\Featureflag\Domain\DTO\FeatureStrategyConfiguration;

/**
 * Доменная сущность фича-флага.
 *
 * Представляет функциональный переключатель с уникальным символьным
 * кодом, названием, описанием, стратегиями доступа, связью с тегом,
 * глобальным состоянием активности и метаданными аудита.
 *
 * Инкапсулирует изменение состояния флага и предоставляет
 * доступ к его основным характеристикам.
 *
 * Сущность не зависит от способа хранения данных и не выполняет
 * операции с базой данных.
 */
final class FeatureFlag
{
    /**
     * Создаёт экземпляр фича-флага.
     *
     * @param string    $code            Уникальный символьный код флага.
     * @param string    $name            Название флага.
     * @param string    $description     Описание назначения флага.
     * @param bool      $enabled         Глобальное состояние активности флага.
     * @param ?int      $tagId           Принадлежность фичи к тегу
     * @param ?DateTimeImmutable $removePlannedAt Дата планового удаления фичи
     * @param list<FeatureStrategyConfiguration> $strategies Стратегии доступа фичи.
     * @param ?DateTimeImmutable $dateCreate Дата создания фичи
     * @param ?DateTimeImmutable $dateUpdate Дата последнего обновления фичи
     * @param ?int      $createdBy        Идентификатор создавшего фичу пользователя
     * @param ?int      $updatedBy        Идентификатор последнего изменившего фичу пользователя
     */
    public function __construct(
        public string $code,
        public string $name,
        public string $description,
        public bool $enabled,
        public ?int $tagId = null,
        public ?DateTimeImmutable $removePlannedAt = null,
        public array $strategies = [],
        public ?DateTimeImmutable $dateCreate = null,
        public ?DateTimeImmutable $dateUpdate = null,
        public ?int $createdBy = null,
        public ?int $updatedBy = null,
    ) {
        // TODO: Добавить проверку, что все стратегии верно описаны - поменять на коллекцию
    }
}
