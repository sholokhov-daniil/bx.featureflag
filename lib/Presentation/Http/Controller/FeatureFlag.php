<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Controller;

use Bitrix\Main\Diag\Debug;
use Sholokhov\Featureflag\Application\Services\ViewOptionsService;
use Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\ListFeatureFlags;
use Sholokhov\Featureflag\Application\UseCase\SetFeatureFlagEnabled;
use Sholokhov\Featureflag\Application\UseCase\UpdateFeatureFlag;
use Sholokhov\Featureflag\Presentation\Http\Query\StrategyCatalog;
use Throwable;
use Exception;
use InvalidArgumentException;
use Override;
use ReflectionParameter;

use Sholokhov\Featureflag\Application\Port\ModulePermissionInterface;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag as FeatureFlagEntity;
use Sholokhov\Featureflag\Domain\Exception\DuplicateFeatureFlagCode;
use Sholokhov\Featureflag\Domain\Exception\EntityNotFound;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagSort;
use Sholokhov\Featureflag\Presentation\Http\AutoWire\ValidationParameter;
use Sholokhov\Featureflag\Presentation\Http\Middleware\ReadAccessMiddleware;
use Sholokhov\Featureflag\Presentation\Http\Middleware\WriteAccessMiddleware;
use Sholokhov\Featureflag\Application\Exception\PersistenceFailure;
use Sholokhov\Featureflag\Presentation\Http\Request\RequestFeatureFlag;
use Sholokhov\Featureflag\Presentation\Http\Request\FeatureToggleRequest;
use Sholokhov\Featureflag\Presentation\Http\Query\FeatureFlagPresenter;
use Sholokhov\Featureflag\Presentation\Http\Response\Feature\ToggleResponse;
use Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagFactory;
use Sholokhov\Featureflag\Presentation\Validation\InvalidStrategyConfiguration;

use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\Context;
use Bitrix\Main\Engine\AutoWire\BinderArgumentException;
use Bitrix\Main\Engine\AutoWire\ExactParameter;
use Bitrix\Main\Engine\AutoWire\Parameter;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Error;
use Bitrix\Main\HttpResponse;
use Bitrix\Main\Validation\ValidationException;

class FeatureFlag extends Controller
{
    /** @return array<string, array{'+prefilters': list<ReadAccessMiddleware|WriteAccessMiddleware>}> */
    #[Override]
    public function configureActions(): array
    {
        $permission = ServiceLocator::getInstance()->get(ModulePermissionInterface::class);
        $writeConfig = ['+prefilters' => [new WriteAccessMiddleware($permission)]];
        $readConfig = ['+prefilters' => [new ReadAccessMiddleware($permission)]];

        return [
            'list' => $readConfig,
            'get' => $readConfig,
            'create' => $writeConfig,
            'update' => $writeConfig,
            'delete' => $writeConfig,
            'toggle' => $writeConfig,
            'strategyList' => $readConfig,
            'saveViewOptions' => $writeConfig,
        ];
    }

    /**
     * @return ExactParameter
     * @throws BinderArgumentException
     */
    #[Override]
    public function getPrimaryAutoWiredParameter(): ExactParameter
    {
        return new ExactParameter(
            FeatureFlagEntity::class,
            'feature',
            static fn(string $className, string $code) => ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\FindFeatureFlag::class)->execute($code),
        );
    }

    /**
     * @return Parameter[]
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
                ListFeatureFlags::class,
                static fn() => ServiceLocator::getInstance()->get(ListFeatureFlags::class),
            ),
            new Parameter(
                CreateFeatureFlag::class,
                static fn() => ServiceLocator::getInstance()->get(CreateFeatureFlag::class),
            ),
            new Parameter(
                UpdateFeatureFlag::class,
                static fn() => ServiceLocator::getInstance()->get(UpdateFeatureFlag::class),
            ),
            new Parameter(
                DeleteFeatureFlag::class,
                static fn() => ServiceLocator::getInstance()->get(DeleteFeatureFlag::class),
            ),
            new Parameter(
                SetFeatureFlagEnabled::class,
                static fn() => ServiceLocator::getInstance()->get(SetFeatureFlagEnabled::class),
            ),
            new Parameter(
                StrategyCatalog::class,
                static fn() => ServiceLocator::getInstance()->get(StrategyCatalog::class),
            ),
            new Parameter(
                ViewOptionsService::class,
                static fn() => ServiceLocator::getInstance()->get(ViewOptionsService::class),
            ),
            new Parameter(
                FeatureFlagFactory::class,
                static fn() => ServiceLocator::getInstance()->get(FeatureFlagFactory::class),
            ),
            new Parameter(
                FeatureFlagPresenter::class,
                static fn() => ServiceLocator::getInstance()->get(FeatureFlagPresenter::class),
            ),
            new ValidationParameter(
                RequestFeatureFlag::class,
                static fn() => RequestFeatureFlag::fromRequest($request),
                $addValidationErrors,
            ),
            new ValidationParameter(
                FeatureToggleRequest::class,
                static fn() => FeatureToggleRequest::fromRequest($request),
                $addValidationErrors,
            ),
        ];
    }

    /**
     * @param ValidationException $e
     *
     * @return void
     */
    #[Override]
    protected function runProcessingValidationException(ValidationException $e): void
    {
        $this->setStatusCode(400);
        parent::runProcessingValidationException($e);
    }

    /**
     * @param \Error $error
     *
     * @return void
     */
    #[Override]
    protected function runProcessingError(\Error $error): void
    {
        $this->setStatusCode(500);
        parent::runProcessingError($error);
    }

    /**
     * @param Exception $e
     *
     * @return void
     */
    #[Override]
    protected function runProcessingException(Exception $e): void
    {
        if ($this->getHttpResponse()->getStatus() < 400) {
            $this->setStatusCode(500);
        }

        parent::runProcessingException($e);
    }

    /**
     * @param BinderArgumentException $e
     *
     * @return void
     */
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
     * @param ListFeatureFlags     $action
     * @param FeatureFlagPresenter $presenter
     *
     * @return array{items: list<array<string, mixed>>}
     */
    public function listAction(ListFeatureFlags $action, FeatureFlagPresenter $presenter): array
    {
        $iterator = $action->execute(new FeatureFlagCriteria(
            sort: FeatureFlagSort::CreatedAtDescNameAsc,
        ));

        return ['items' => $presenter->present($iterator)];
    }

    /**
     * @param FeatureFlagEntity    $feature
     * @param FeatureFlagPresenter $presenter
     *
     * @return array<string, mixed>
     */
    public function getAction(FeatureFlagEntity $feature, FeatureFlagPresenter $presenter): array
    {
        return $presenter->present([$feature])[0];
    }

    /** @return array<string, mixed>|null */
    public function createAction(
        RequestFeatureFlag $request,
        CreateFeatureFlag $useCase,
        FeatureFlagFactory $factory,
        FeatureFlagPresenter $presenter,
    ): ?array {
        try {
            $feature = $factory->create($request->toInput());
            return $presenter->present([$useCase->execute($feature)])[0];
        } catch (Throwable $exception) {
            $this->addApplicationError($exception);
            return null;
        }
    }

    /** @return array<string, mixed>|null */
    public function updateAction(
        RequestFeatureFlag $request,
        UpdateFeatureFlag $useCase,
        FeatureFlagFactory $factory,
        FeatureFlagPresenter $presenter,
    ): ?array {
        try {
            $feature = $factory->create($request->toInput());
            return $presenter->present([$useCase->execute($feature)])[0];
        } catch (Throwable $exception) {
            $this->addApplicationError($exception);
            return null;
        }
    }

    public function deleteAction(
        FeatureFlagEntity $feature,
        DeleteFeatureFlag $useCase,
    ): void {
        try {
            $useCase->execute($feature->code);
        } catch (Throwable $exception) {
            $this->addApplicationError($exception);
        }
    }

    public function toggleAction(
        FeatureFlagEntity $feature,
        ?FeatureToggleRequest $request,
        SetFeatureFlagEnabled $useCase,
    ): ?ToggleResponse {
        if ($request === null || $request->enabled === null) {
            return null;
        }

        try {
            $updated = $useCase->execute($feature->code, $request->enabled);

            return new ToggleResponse(enabled: $updated->enabled);
        } catch (Throwable $exception) {
            $this->addApplicationError($exception);
            return null;
        }
    }

    /** @return array{items: list<array<string, mixed>>} */
    public function strategyListAction(StrategyCatalog $catalog): array
    {
        return ['items' => $catalog->all()];
    }

    /** @return array{viewOptions: array{displayMode: string}}|null */
    public function saveViewOptionsAction(
        string $displayMode,
        ViewOptionsService $service,
    ): ?array {
        try {
            return $service->saveViewOptions($displayMode);
        } catch (InvalidArgumentException $exception) {
            $this->addError(new Error($exception->getMessage(), 'INVALID_DISPLAY_MODE'));
            return null;
        }
    }

    private function addApplicationError(Throwable $exception): void
    {
        if ($exception instanceof InvalidStrategyConfiguration) {
            $this->addErrors($exception->getErrors());
            return;
        }

        if ($exception instanceof DuplicateFeatureFlagCode) {
            $this->addError(new Error('Флаг с таким кодом уже существует', 'DUPLICATE_CODE', ['field' => 'code']));
            return;
        }

        if ($exception instanceof EntityNotFound) {
            $this->addError(new Error($exception->getMessage(), 'NOT_FOUND'));
            return;
        }

        if ($exception instanceof InvalidArgumentException) {
            $this->addError(new Error($exception->getMessage(), 'INVALID_ARGUMENT'));
            return;
        }

        if ($exception instanceof PersistenceFailure) {
            $this->addError(new Error('Ошибка при сохранении данных', 'PERSISTENCE_ERROR'));
            return;
        }

        $this->addError(new Error('Внутренняя ошибка модуля', 'INTERNAL_ERROR'));
    }

    private function setStatusCode(int $statusCode): void
    {
        $this->getHttpResponse()->setStatus($statusCode);
    }

    private function getHttpResponse(): HttpResponse
    {
        $response = Context::getCurrent()->getResponse();
        if (!$response instanceof HttpResponse) {
            throw new \LogicException('An HTTP response is required to set or inspect the status code.');
        }

        return $response;
    }
}
