<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Http\Controller;

use Bitrix\Main\Application;
use Bitrix\Main\Context;
use Bitrix\Main\DI\Exception\CircularDependencyException;
use Bitrix\Main\DI\Exception\ServiceNotFoundException;
use Bitrix\Main\Diag\Debug;
use Bitrix\Main\Engine\Action;
use Bitrix\Main\Engine\Response\Json;
use Bitrix\Main\Response;
use Bitrix\Main\Validation\ValidationException;
use Exception;
use Override;
use ReflectionParameter;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Presentation\Http\Controller\ResponseTrait;
use Sholokhov\Featureflag\Presentation\Http\Request\RequestFeatureFlag;
use Sholokhov\Featureflag\Presentation\Http\Response\Feature\FeatureResponse;
use Throwable;

use Sholokhov\Featureflag\DTO\FeatureFlagPayload;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag as DTO;
use Sholokhov\Featureflag\Feature;
use Sholokhov\Featureflag\Http\AutoWire\ValidationParameter;
use Sholokhov\Featureflag\Http\Middleware\WriteAccessMiddleware;
use Sholokhov\Featureflag\Http\Middleware\ReadAccessMiddleware;
use Sholokhov\Featureflag\Http\Request\FeatureToggleRequest;
use Sholokhov\Featureflag\Http\Request\TagCreateRequest;
use Sholokhov\Featureflag\Http\Request\TagIdRequest;
use Sholokhov\Featureflag\Http\Request\TagUpdateRequest;
use Sholokhov\Featureflag\Infrastructure\Logger\LegacyLogger;
use Sholokhov\FeatureFlag\Infrastructure\Result\FailureResultTrait;
use Sholokhov\Featureflag\Presentation\Http\Response\Feature\ToggleResponse;
use Sholokhov\Featureflag\ServiceProvider;
use Sholokhov\Featureflag\Application\Services\FeatureFlagServiceInterface;

use Bitrix\Main\Error;
use Bitrix\Main\Result;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\ObjectNotFoundException;
use Bitrix\Main\Engine\AutoWire\Parameter;
use Bitrix\Main\Engine\AutoWire\ExactParameter;
use Bitrix\Main\Engine\AutoWire\BinderArgumentException;

use Psr\Container\NotFoundExceptionInterface;

/**
 * HTTP-контроллер админки фича-флагов.
 *
 * @todo Сделать так, чтобы ошибки не возвращались со статусом 200
 * Контроллер остаётся thin-layer:
 * - получает request DTO через AutoWire;
 * - делегирует операции сервису;
 * - преобразует Result сервиса в HTTP-ответ.
 */
final class FeatureFlag extends Controller
{
    use FailureResultTrait,
        ResponseTrait;

    /**
     * @return array<string, array<string, mixed>>
     * @throws ObjectNotFoundException
     * @throws CircularDependencyException
     * @throws ServiceNotFoundException
     */
    #[Override]
    public function configureActions(): array
    {
        $permission = ServiceProvider::getModulePermission();

        $writeConfig = [
            '+prefilters' => [
                new WriteAccessMiddleware($permission)
            ]
        ];

        $readConfig = [
            '+prefilters' => [
                new ReadAccessMiddleware($permission)
            ]
        ];

        return [
            'list' => $readConfig,
            'get' => $readConfig,
            'create' => $writeConfig,
            'update' => $writeConfig,
            'delete' => $writeConfig,
            'toggle' => $writeConfig,


            'tagList' => $readConfig,
            'tagCreate' => $writeConfig,
            'tagUpdate' => $writeConfig,
            'tagDelete' => $writeConfig,
            'strategyList' => $readConfig,
            'saveViewOptions' => $readConfig,
        ];
    }

    /**
     * @return ExactParameter
     * @throws BinderArgumentException
     * @todo Добавить обработку отсутствия фичи на уровне контроллера
     */
    #[Override]
    public function getPrimaryAutoWiredParameter(): ExactParameter
    {
        return new ExactParameter(
            DTO::class,
            'feature',
            fn(string $className, string $code) => ServiceProvider::getFeatureRepository()->findByCode($code)
        );
    }

    /**
     * Регистрирует зависимости для автоподстановки в action-методы.
     *
     * @return array<int, Parameter>
     */
    #[Override]
    public function getAutoWiredParameters(): array
    {
        $request = $this->getRequest();
        $addValidationErrors = function (array $errors): void {
            $this->addErrors($errors);
        };

        return [
            new Parameter(
                FeatureFlagServiceInterface::class,
                static fn() => ServiceProvider::getAdminFeatureFlagService(),
            ),
            new Parameter(
                FeatureFlagRepositoryInterface::class,
                static fn() => ServiceProvider::getFeatureRepository()
            ),
            new ValidationParameter(
                FeatureFlagPayload::class,
                static fn() => FeatureFlagPayload::fromRequest($request),
                $addValidationErrors,
            ),
            new ValidationParameter(
                FeatureToggleRequest::class,
                static fn() => FeatureToggleRequest::fromRequest($request),
                $addValidationErrors,
            ),
            new ValidationParameter(
                TagCreateRequest::class,
                static fn() => TagCreateRequest::fromRequest($request),
                $addValidationErrors,
            ),
            new ValidationParameter(
                TagUpdateRequest::class,
                static fn() => TagUpdateRequest::fromRequest($request),
                $addValidationErrors,
            ),
            new ValidationParameter(
                TagIdRequest::class,
                static fn() => TagIdRequest::fromRequest($request),
                $addValidationErrors,
            ),
            new ValidationParameter(
                RequestFeatureFlag::class,
                static fn() => RequestFeatureFlag::fromRequest($request),
                $addValidationErrors
            ),
        ];
    }

    #[Override]
    protected function runProcessingValidationException(ValidationException $e): void
    {
        $this->setStatusCode(400);
        parent::runProcessingValidationException($e);
    }

    #[Override]
    protected function runProcessingError(\Error $error): void
    {
        $this->setStatusCode(500);
        parent::runProcessingError($error);
    }

    #[Override]
    protected function runProcessingException(Exception $e): void
    {
        $status = Context::getCurrent()->getResponse()->getStatus();

        if ($status < 400) {
            $this->setStatusCode(500);
        }

        parent::runProcessingException($e);
    }

    #[Override]
    protected function runProcessingBinderThrowable(BinderArgumentException $e): void
    {
        $parameter = $e->getParameter();

        if ($parameter instanceof ReflectionParameter && $parameter->getName() === 'feature') {
            $this->setStatusCode(404);
            $this->addError(new Error('Фича-флаг не найден', 'NOT_FOUND'));
            return;
        }

        $this->setStatusCode(400);
        parent::runProcessingBinderThrowable($e);
    }

    /**
     * Возвращает список фича-флагов.
     *
     * @param FeatureFlagServiceInterface $service
     *
     * @todo Добавить постраничку
     * @return iterable<DTO>
     */
    public function listAction(FeatureFlagServiceInterface $service): iterable
    {
        return [
            'items' => $service->list()
        ];
    }

    /**
     * Возвращает детальные данные фича-флага.
     *
     * @param DTO $feature
     *
     * @return FeatureResponse
     */
    public function getAction(DTO $feature): FeatureResponse
    {
        return FeatureResponse::fromEntity($feature);
    }

    /**
     * Создаёт фича-флаг.
     *
     * @param RequestFeatureFlag               $request
     * @param FeatureFlagServiceInterface $service
     *
     * @return array<string, mixed>|null
     */
    public function createAction(
        RequestFeatureFlag $request,
        FeatureFlagServiceInterface $service
    ): ?FeatureResponse {
        $result = $service->create($request);

        if (!$result->isSuccess()) {
            $this->addErrors($result->getErrors());
            return null;
        }

        // TODO: может быть ошибка
        return FeatureResponse::fromEntity(
            $result->getFeature()
        );
    }

    /**
     * Обновляет фича-флаг.
     *
     * @param RequestFeatureFlag               $request
     * @param FeatureFlagServiceInterface $service
     *
     * @return FeatureResponse|null
     */
    public function updateAction(
        RequestFeatureFlag $request,
        FeatureFlagServiceInterface $service
    ): ?FeatureResponse {
        $result = $service->update($request);

        if (!$result->isSuccess()) {
            $this->addErrors($result->getErrors());
            return null;
        }

        // TODO: может быть ошибка
        return FeatureResponse::fromEntity(
            $result->getFeature()
        );
    }

    /**
     * Удаляет фича-флаг.
     *
     * @param DTO                              $feature
     * @param FeatureFlagServiceInterface $service
     *
     * @return void
     */
    public function deleteAction(DTO $feature, FeatureFlagServiceInterface $service): void
    {
        $result = $service->delete($feature->code);

        if (!$result->isSuccess()) {
            $this->addErrors($result->getErrors());
        }
    }

    /**
     * Переключает активность фича-флага.
     *
     * @param DTO                              $feature
     * @param bool                             $enabled
     * @param FeatureFlagServiceInterface $service
     *
     * @return ToggleResponse|null
     */
    public function toggleAction(
        DTO $feature,
        bool $enabled,
        FeatureFlagServiceInterface $service
    ): ?ToggleResponse {
        $result = $service->toggle($feature->code, $enabled);

        if (!$result->isSuccess()) {
            $this->addErrors($result->getErrors());
            return null;
        }

        return new ToggleResponse(enabled: $enabled);
    }


















    /**
     * Возвращает список тегов фича-флагов.
     *
     * @param FeatureFlagServiceInterface $service
     *
     * @return array<string, mixed>|null
     * @todo Переработать
     */
    public function tagListAction(FeatureFlagServiceInterface $service): ?array
    {
        return $this->resolveServiceResult(
            $service->tagList(),
        );
    }

    /**
     * Создаёт тег.
     *
     * @param TagCreateRequest|null            $request
     * @param FeatureFlagServiceInterface $service
     *
     * @return array<string, mixed>|null
     * @todo Переработать
     */
    public function tagCreateAction(?TagCreateRequest $request, FeatureFlagServiceInterface $service): ?array
    {
        if ($request === null) {
            return null;
        }

        return $this->resolveServiceResult(
            $service->tagCreate($request->name),
        );
    }

    /**
     * Обновляет тег.
     *
     * @param TagUpdateRequest|null            $request
     * @param FeatureFlagServiceInterface $service
     *
     * @return array<string, mixed>|null
     * @todo Переработать
     */
    public function tagUpdateAction(?TagUpdateRequest $request, FeatureFlagServiceInterface $service): ?array
    {
        if ($request === null) {
            return null;
        }

        return $this->resolveServiceResult(
            $service->tagUpdate($request->id, $request->name),
        );
    }

    /**
     * Удаляет тег.
     *
     * @param TagIdRequest|null                $request
     * @param FeatureFlagServiceInterface $service
     *
     * @return array<string, mixed>|null
     * @todo Переработать
     */
    public function tagDeleteAction(?TagIdRequest $request, FeatureFlagServiceInterface $service): ?array
    {
        if ($request === null) {
            return null;
        }

        return $this->resolveServiceResult(
            $service->tagDelete($request->id),
        );
    }

    /**
     * Возвращает список доступных стратегий доступа.
     *
     * @param FeatureFlagServiceInterface $service
     *
     * @return array<string, mixed>|null
     * @todo Переработать
     */
    public function strategyListAction(FeatureFlagServiceInterface $service): ?array
    {
        return $this->resolveServiceResult(
            $service->strategyList(),
        );
    }

    /**
     * Сохраняет пользовательские настройки отображения списка фича-флагов.
     *
     * @param string                           $displayMode
     * @param FeatureFlagServiceInterface $service
     *
     * @return array<string, mixed>|null
     * @todo Переработать
     */
    public function saveViewOptionsAction(string $displayMode, FeatureFlagServiceInterface $service): ?array
    {
        return $this->resolveServiceResult(
            $service->saveViewOptions($displayMode),
        );
    }

    /**
     * Преобразует сервисный Result в формат ответа контроллера.
     *
     * @param Result $result
     *
     * @return array<string, mixed>|null
     */
    private function resolveServiceResult(Result $result): ?array
    {
        if (!$result->isSuccess()) {
            $this->addErrors($result->getErrors());
            return null;
        }

        return $result->getData();
    }
}
