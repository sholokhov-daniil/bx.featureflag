<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Response\Tag;

use Sholokhov\Featureflag\Domain\Entity\Tag;
use Bitrix\Main\Type\Contract\Arrayable;

/**
 * Структура тега фича-флага в ответе сервера
 */
final readonly class TagResponse implements Arrayable
{
    public function __construct(
        public int $id,
        public string $name,
        public int $sort,
        public string $color = '#64748b',
        public int $featureFlagsCount = 0,
        public int $enabledFlagsCount = 0,
    )
    {
    }

    /**
     * Создание сущности ответа на основе объекта
     *
     * @param Tag $tag
     *
     * @return static
     */
    public static function fromEntity(
        Tag $tag,
        int $featureFlagsCount = 0,
        int $enabledFlagsCount = 0,
    ): static
    {
        return new static(
            id: $tag->getId(),
            name: $tag->getName(),
            sort: $tag->getSort(),
            color: $tag->getColor(),
            featureFlagsCount: $featureFlagsCount,
            enabledFlagsCount: $enabledFlagsCount,
        );
    }

    /**
     * Преобразование структуры ответа в ассоциативный массив
     *
     * @return array{id: int, name: string, sort: int, color: string, featureFlagsCount: int, enabledFlagsCount: int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sort' => $this->sort,
            'color' => $this->color,
            'featureFlagsCount' => $this->featureFlagsCount,
            'enabledFlagsCount' => $this->enabledFlagsCount,
        ];
    }
}
