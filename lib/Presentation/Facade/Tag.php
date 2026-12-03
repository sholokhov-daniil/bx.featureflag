<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Facade;

use Bitrix\Main\Error;
use Bitrix\Main\Result;
use Sholokhov\Featureflag\Application\Services\TagService;
use Sholokhov\Featureflag\Domain\Repository\Criteria\TagCriteria;
use Throwable;

final readonly class Tag implements TagInterface
{
    public function __construct(private TagService $service)
    {
    }

    public function list(?int $limit = null, int $offset = 0): Result
    {
        return $this->execute(function () use ($limit, $offset): array {
            $tags = [];
            foreach ($this->service->list(new TagCriteria(limit: $limit, offset: $offset)) as $tag) {
                $tags[] = $tag;
            }
            return ['tags' => $tags];
        });
    }

    public function get(int $id): Result
    {
        return $this->execute(function () use ($id): array {
            foreach ($this->service->list(new TagCriteria(id: $id, limit: 1)) as $tag) {
                return ['tag' => $tag];
            }
            return ['tag' => null];
        });
    }

    public function create(string $name): Result
    {
        return $this->execute(fn(): array => ['tag' => $this->service->createNamed($name)]);
    }

    public function rename(int $id, string $name): Result
    {
        return $this->execute(fn(): array => ['tag' => $this->service->rename($id, $name)]);
    }

    public function delete(int $id): Result
    {
        return $this->execute(function () use ($id): array {
            $this->service->delete($id);
            return ['id' => $id];
        });
    }

    /** @param callable(): array<string, mixed> $operation */
    private function execute(callable $operation): Result
    {
        $result = new Result();
        try {
            return $result->setData($operation());
        } catch (Throwable $exception) {
            AddMessage2Log($exception, 'sholokhov.featureflag');
            return $result->addError(new Error($exception->getMessage()));
        }
    }
}
