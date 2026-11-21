<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Controller;

use Bitrix\Main\Context;

/**
 * Вспомогательный класс, для работы с ответом контроллера
 */
trait ResponseTrait
{
    /**
     * Установка HTTP статуса
     *
     * @param int $statusCode
     *
     * @return void
     */
    public function setStatusCode(int $statusCode = 500): void
    {
        Context::getCurrent()->getResponse()->setStatus($statusCode);
    }
}