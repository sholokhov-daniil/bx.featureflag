<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Controller;


use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\Engine\AutoWire\Parameter;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Error;
use InvalidArgumentException;
use Override;
use Sholokhov\Featureflag\Application\Services\TagService;
use Sholokhov\Featureflag\Domain\Exception\DuplicateTagName;
use Sholokhov\Featureflag\Domain\Exception\EntityNotFound;
use Sholokhov\Featureflag\Presentation\Http\AutoWire\ValidationParameter;
use Sholokhov\Featureflag\Presentation\Http\Middleware\ReadAccessMiddleware;
use Sholokhov\Featureflag\Presentation\Http\Middleware\WriteAccessMiddleware;
use Sholokhov\Featureflag\Presentation\Http\Request\TagCreateRequest;
use Sholokhov\Featureflag\Presentation\Http\Request\TagIdRequest;
use Sholokhov\Featureflag\Presentation\Http\Request\TagUpdateRequest;
use Sholokhov\Featureflag\Presentation\Http\Response\Tag\TagResponse;
use Sholokhov\Featureflag\Application\Exception\PersistenceFailure;
use Throwable;

final class Tag extends Controller
{
    /** @return array<string, array{'+prefilters': list<ReadAccessMiddleware|WriteAccessMiddleware>}> */
    #[Override]
    public function configureActions(): array
    {
        $permission = ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\Port\ModulePermissionInterface::class);

        return [
            'list' => ['+prefilters' => [new ReadAccessMiddleware($permission)]],
            'create' => ['+prefilters' => [new WriteAccessMiddleware($permission)]],
            'update' => ['+prefilters' => [new WriteAccessMiddleware($permission)]],
            'delete' => ['+prefilters' => [new WriteAccessMiddleware($permission)]],
        ];
    }

    #[Override]
    public function getAutoWiredParameters(): array
    {
        $request = $this->getRequest();
        $addValidationErrors = function (array $errors): void {
            $this->addErrors($errors);
        };

        return [
            new Parameter(TagService::class, static fn() => ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Application\Services\TagService::class)),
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
        ];
    }

    /** @return array{items: list<TagResponse>} */
    public function listAction(TagService $service): array
    {
        $tags = $service->list();
        $usageCounts = $service->usageCounts();

        return ['items' => array_map(
            static function ($tag) use ($usageCounts): TagResponse {
                $counts = $usageCounts[$tag->getId()] ?? ['total' => 0, 'enabled' => 0];

                return TagResponse::fromEntity($tag, $counts['total'], $counts['enabled']);
            },
            iterator_to_array($tags, false),
        )];
    }

    /** @return array{tag: TagResponse}|null */
    public function createAction(?TagCreateRequest $request, TagService $service): ?array
    {
        if ($request === null) {
            return null;
        }

        try {
            return ['tag' => TagResponse::fromEntity($service->createNamed($request->name, $request->color))];
        } catch (Throwable $exception) {
            $this->addTagError($exception);
            return null;
        }
    }

    /** @return array{tag: TagResponse}|null */
    public function updateAction(?TagUpdateRequest $request, TagService $service): ?array
    {
        if ($request === null) {
            return null;
        }

        try {
            return ['tag' => TagResponse::fromEntity($service->updateSettings((int)$request->id, $request->name, $request->color))];
        } catch (Throwable $exception) {
            $this->addTagError($exception);
            return null;
        }
    }

    /** @return array{id: int}|null */
    public function deleteAction(?TagIdRequest $request, TagService $service): ?array
    {
        if ($request === null) {
            return null;
        }

        try {
            $id = (int)$request->id;
            $service->delete($id);

            return ['id' => $id];
        } catch (Throwable $exception) {
            $this->addTagError($exception);
            return null;
        }
    }

    private function addTagError(Throwable $exception): void
    {
        if ($exception instanceof DuplicateTagName) {
            $this->addError(new Error('Тег с таким названием уже существует', 'DUPLICATE', ['field' => 'name']));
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
}
