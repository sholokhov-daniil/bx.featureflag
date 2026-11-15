<?php

namespace Sholokhov\Featureflag\Application\UseCase;

use Bitrix\Main\Result;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\FeatureFlag\Infrastructure\Result\FailureResultTrait;

/**
 * Сценарий удаления фича-флага из глобального реестра.
 *
 * Не выполняет проверку runtime-правил и стратегий доступа.
 */
final readonly class DeleteFeatureFlag
{
    use FailureResultTrait;

    public function __construct(
        private FeatureFlagRepositoryInterface $repository,
    ) {
    }

    /**
     * Выполняет действие по удалению фича-флага
     *
     * @param string $code Символьный код флага
     *
     * @return Result
     */
    public function execute(string $code): Result
    {
        return $this->repository->deleteByCode($code);
    }
}