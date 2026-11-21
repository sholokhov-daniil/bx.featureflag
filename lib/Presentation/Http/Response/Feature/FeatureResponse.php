<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Response\Feature;

use Bitrix\Main\Type\Contract\Arrayable;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;

/**
 * Структура фичи-флага в ответе сервера
 */
final class FeatureResponse extends FeatureFlag implements Arrayable
{
    /**
     * Создает объект ответа на основе описания флага
     *
     * @param FeatureFlag $feature
     *
     * @return self
     */
    public static function fromEntity(FeatureFlag $feature): self
    {
        return new self(
            code: $feature->code,
            name: $feature->name,
            description: $feature->description,
            enabled: $feature->enabled,
            tagId: $feature->tagId,
            removePlannedAt: $feature->removePlannedAt,
            strategies: $feature->strategies,
        );
    }

    /**
     * Преобразование объекта в массив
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
            'removePlannedAt' => $this->removePlannedAt,
            'strategies' => $this->strategies,
        ];
    }
}