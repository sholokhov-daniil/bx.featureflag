<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Request;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;

use Bitrix\Main\HttpRequest;
use Bitrix\Main\ObjectException;
use Bitrix\Main\Type\DateTime;

/**
 * Сущность фичи-флага, которая формируется на основании HTTP запроса
 */
final class RequestFeatureFlag extends FeatureFlag
{
    /**
     * Создание на основе
     *
     * @param HttpRequest $request
     *
     * @return self
     * @throws ObjectException
     */
    public static function fromRequest(HttpRequest $request): self
    {
        return new self(
            code: (string)$request->get('code'),
            name: (string)$request->get('name'),
            description: (string)$request->get('description'),
            enabled: (bool)$request->get('enabled'),
            tagId: (int)$request->get('tagId'),
            removePlannedAt: new DateTime(trim((string)$request->get('removePlannedAt'))),
            strategies: (array)$request->get('strategies'),
        );
    }
}