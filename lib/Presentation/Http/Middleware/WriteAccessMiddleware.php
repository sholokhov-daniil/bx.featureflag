<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Middleware;

use Bitrix\Main\Context;
use Bitrix\Main\Engine\ActionFilter\Base;
use Bitrix\Main\Error;
use Bitrix\Main\Event;
use Bitrix\Main\EventResult;
use Bitrix\Main\HttpResponse;
use Bitrix\Main\Localization\Loc;
use Sholokhov\Featureflag\Application\Port\ModulePermissionInterface;

Loc::loadMessages(__FILE__);

/**
 * Middleware-прослойка (Bitrix prefilter) для проверки прав на изменение.
 */
final class WriteAccessMiddleware extends Base
{
    private const ERROR_ACCESS_DENIED = 'access_denied';
    private ModulePermissionInterface $permission;

    public function __construct(ModulePermissionInterface $permission)
    {
        $this->permission = $permission;
        parent::__construct();
    }

    /**
     * @param Event $event
     * @return EventResult|null
     */
    public function onBeforeAction(Event $event): ?EventResult
    {
        if ($this->permission->canWrite()) {
            return null;
        }

        $response = Context::getCurrent()->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('An HTTP response is required to set the status code.');
        }
        $response->setStatus(403);
        $this->addError(new Error(
            (string)Loc::getMessage('SHOLOKHOV_FEATUREFLAG_ACCESS_DENIED'),
            self::ERROR_ACCESS_DENIED,
        ));

        return new EventResult(EventResult::ERROR, null, null, $this);
    }
}
