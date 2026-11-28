<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Controller;


use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\Context;
use Bitrix\Main\Engine\AutoWire\BinderArgumentException;
use Bitrix\Main\Engine\AutoWire\ExactParameter;
use Bitrix\Main\Engine\AutoWire\Parameter;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Error;
use Bitrix\Main\Validation\ValidationException;
use Exception;
use InvalidArgumentException;
use Override;
use ReflectionParameter;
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
use Sholokhov\Featureflag\Presentation\Http\Response\Feature\FeatureResponse;
use Sholokhov\Featureflag\Presentation\Http\Response\Feature\ToggleResponse;
use Sholokhov\Featureflag\Presentation\Http\Validation\StrategyConfigurationValidator;
use Throwable;

/** HTTP adapter for the admin feature flag use cases. */
class FeatureFlag extends Controller
{
    #[Override]
    public function configureActions(): array
    {
        $permission = ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\Port\ModulePermissionInterface::class);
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

    #[Override]
    public function getPrimaryAutoWiredParameter(): ExactParameter
    {
        return new ExactParameter(
            FeatureFlagEntity::class,
            'feature',
            static fn(string $className, string $code) => ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\FindFeatureFlag::class)->execute($code),
        );
    }

    #[Override]
    public function getAutoWiredParameters(): array
    {
        $request = $this->getRequest();
        $addValidationErrors = function (array $errors): void {
            $this->addErrors($errors);
        };

        return [
            new Parameter(
                \Sholokhov\Featureflag\Application\UseCase\ListFeatureFlags::class,
                static fn() => ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\ListFeatureFlags::class),
            ),
            new Parameter(
                \Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag::class,
                static fn() => ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag::class),
            ),
            new Parameter(
                \Sholokhov\Featureflag\Application\UseCase\UpdateFeatureFlag::class,
                static fn() => ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\UpdateFeatureFlag::class),
            ),
            new Parameter(
                \Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag::class,
                static fn() => ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag::class),
            ),
            new Parameter(
                \Sholokhov\Featureflag\Application\UseCase\SetFeatureFlagEnabled::class,
                static fn() => ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\UseCase\SetFeatureFlagEnabled::class),
            ),
            new Parameter(
                \Sholokhov\Featureflag\Presentation\Http\Query\StrategyCatalog::class,
                static fn() => ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Presentation\Http\Query\StrategyCatalog::class),
            ),
            new Parameter(
                \Sholokhov\Featureflag\Application\Services\ViewOptionsService::class,
                static fn() => ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\Services\ViewOptionsService::class),
            ),
            new Parameter(
                StrategyConfigurationValidator::class,
                static fn() => new StrategyConfigurationValidator(ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyRegistryInterface::class)),
            ),
            new ValidationParameter(
                RequestFeatureFlag::class,
                static fn() => RequestFeatureFlag::fromRequest($request),
                $addValidationErrors,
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
        if (Context::getCurrent()->getResponse()->getStatus() < 400) {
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

    public function listAction(\Sholokhov\Featureflag\Application\UseCase\ListFeatureFlags $useCase): array
    {
        $features = $useCase->execute(new FeatureFlagCriteria(
            sort: FeatureFlagSort::CreatedAtDescNameAsc,
        ));

        return ['items' => array_map(
            static fn(FeatureFlagEntity $feature): FeatureResponse => FeatureResponse::fromEntity($feature),
            iterator_to_array($features, false),
        )];
    }

    public function getAction(FeatureFlagEntity $feature): FeatureResponse
    {
        return FeatureResponse::fromEntity($feature);
    }

    public function createAction(
        RequestFeatureFlag $request,
        \Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag $useCase,
        StrategyConfigurationValidator $strategyValidator,
    ): ?FeatureResponse {
        try {
            $feature = $this->toFeatureEntity($request, $strategyValidator);
            if ($feature === null) {
                return null;
            }

            return FeatureResponse::fromEntity($useCase->execute($feature));
        } catch (Throwable $exception) {
            $this->addApplicationError($exception);
            return null;
        }
    }

    public function updateAction(
        RequestFeatureFlag $request,
        \Sholokhov\Featureflag\Application\UseCase\UpdateFeatureFlag $useCase,
        StrategyConfigurationValidator $strategyValidator,
    ): ?FeatureResponse {
        try {
            $feature = $this->toFeatureEntity($request, $strategyValidator);
            if ($feature === null) {
                return null;
            }

            return FeatureResponse::fromEntity($useCase->execute($feature));
        } catch (Throwable $exception) {
            $this->addApplicationError($exception);
            return null;
        }
    }

    public function deleteAction(
        FeatureFlagEntity $feature,
        \Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag $useCase,
    ): void {
        try {
            $useCase->execute($feature->getCode());
        } catch (Throwable $exception) {
            $this->addApplicationError($exception);
        }
    }

    public function toggleAction(
        FeatureFlagEntity $feature,
        bool $enabled,
        \Sholokhov\Featureflag\Application\UseCase\SetFeatureFlagEnabled $useCase,
    ): ?ToggleResponse {
        try {
            $updated = $useCase->execute($feature->getCode(), $enabled);

            return new ToggleResponse(enabled: $updated->isEnabled());
        } catch (Throwable $exception) {
            $this->addApplicationError($exception);
            return null;
        }
    }

    public function strategyListAction(\Sholokhov\Featureflag\Presentation\Http\Query\StrategyCatalog $catalog): array
    {
        return ['items' => $catalog->all()];
    }

    public function saveViewOptionsAction(
        string $displayMode,
        \Sholokhov\Featureflag\Application\Services\ViewOptionsService $service,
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

    private function toFeatureEntity(
        RequestFeatureFlag $request,
        StrategyConfigurationValidator $validator,
    ): ?FeatureFlagEntity
    {
        $result = $validator->validateBulk($request->strategies);
        if (!$result->isSuccess()) {
            $this->addErrors($result->getErrors());
            return null;
        }

        $strategies = $result->getData()['strategies'] ?? [];

        return $request->toEntity(is_array($strategies) ? $strategies : []);
    }

    private function setStatusCode(int $statusCode): void
    {
        Context::getCurrent()->getResponse()->setStatus($statusCode);
    }
}
