<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Entity;

use Bitrix\Main\Type\Contract\Arrayable;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\Validation\Rule\Min;
use Bitrix\Main\Validation\Rule\Length;
use Bitrix\Main\Validation\Rule\NotEmpty;
use Bitrix\Main\Validation\Rule\RegExp;

/**
 * Доменная сущность фича-флага.
 *
 * Представляет функциональный переключатель с уникальным символьным
 * кодом, названием, описанием и глобальным состоянием активности.
 *
 * Инкапсулирует изменение состояния флага и предоставляет
 * доступ к его основным характеристикам.
 *
 * Сущность не зависит от способа хранения данных и не выполняет
 * операции с базой данных.
 */
class FeatureFlag implements Arrayable
{
    /**
     * Создаёт экземпляр фича-флага.
     *
     * @param string    $code            Уникальный символьный код флага.
     * @param string    $name            Название флага.
     * @param string    $description     Описание назначения флага.
     * @param bool      $enabled         Глобальное состояние активности флага.
     * @param ?int      $tagId           Принадлежность фичи к тегу
     * @param ?DateTime $removePlannedAt Дата планового удаления фичи
     * @param array     $strategies      Стратегии доступноси фичи
     */
    public function __construct(
        #[NotEmpty(errorMessage: 'Не заполнен код флага')]
        #[RegExp('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', errorMessage: 'Код флага может содержать только буквы, цифры, ".", "_" и "-"')]
        #[Length(max: 255, errorMessage: 'Код флага не должен быть длиннее 255 символов')]
        public string $code,
        #[NotEmpty(errorMessage: 'Не заполнено название флага')]
        #[Length(max: 255, errorMessage: 'Название флага не должно быть длиннее 255 символов')]
        public string $name,
        #[Length(max: 5000, errorMessage: 'Описание флага не должно быть длиннее 5000 символов')]
        public string $description,
        public bool $enabled,
        #[Min(min: 0, errorMessage: 'Неправильное значение тега')]
        public ?int $tagId = null,
        public ?DateTime $removePlannedAt = null,
        public array $strategies = [],
    ) {
    }

    /**
     * Преобразования сущности в массив
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'enabled' => $this->enabled,
            'tagId' => $this->tagId,
            'removePlannedAt' => (string)$this->removePlannedAt,
            'strategies' => $this->strategies,
        ];
    }
}
