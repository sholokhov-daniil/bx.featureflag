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
        public int $sort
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
    public static function fromEntity(Tag $tag): static
    {
        return new static(
            id: $tag->getId(),
            name: $tag->getName(),
            sort: $tag->getSort()
        );
    }

    /**
     * Преобразование структуры ответа в ассоциативный массив
     *
     * @return array{id: int, name: string, sort: int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sort' => $this->sort,
        ];
    }
}
