<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Services;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagCriteria;
use Sholokhov\Featureflag\Domain\Repository\Criteria\FeatureFlagSort;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\FeatureFlag\Infrastructure\Result\FeatureResult;
use Throwable;

use Sholokhov\Featureflag\Feature;
use Sholokhov\Featureflag\Field\FieldInterface;
use Sholokhov\Featureflag\ORM\FeatureTable;
use Sholokhov\Featureflag\ORM\FeatureTagTable;
use Sholokhov\Featureflag\ServiceProvider;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\Error;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\Result;
use Bitrix\Main\SystemException;

use Psr\Container\NotFoundExceptionInterface;

/**
 * Координирует админские сценарии управления фича-флагами.
 *
 * Сервис оставляет за собой orchestration layer:
 * - валидирует простые scalar-параметры, которые приходят не через DTO;
 * - делегирует запись флагов доменному репозиторию/фасаду;
 * - выполняет CRUD тегов;
 * - передаёт ORM-строки presenter-классу для формирования API-ответа.
 */
final class FeatureFlagService implements FeatureFlagServiceInterface
{
    private const int MAX_TAG_NAME_LENGTH = 255;
    private const string VIEW_OPTIONS_CATEGORY = 'sholokhov.featureflag';
    private const string VIEW_OPTIONS_NAME = 'admin_list_view';
    private const string DISPLAY_MODE_CARDS = 'cards';
    private const string DISPLAY_MODE_TABLE = 'table';

    /**
     * @var AdminFeatureFlagPresenter Presenter API-ответов админки.
     */
    private readonly AdminFeatureFlagPresenter $presenter;

    /**
     * @var AdminFeatureFlagErrorMapper Mapper ошибок админского API.
     */
    private readonly AdminFeatureFlagErrorMapper $errorMapper;

    private readonly FeatureFlagRepositoryInterface $repository;

    /**
     * Создаёт сервис админских операций фича-флагов.
     *
     * @param AdminFeatureFlagPresenter|null   $presenter   Presenter API-ответов; null создаёт presenter по умолчанию.
     * @param AdminFeatureFlagErrorMapper|null $errorMapper Mapper ошибок; null создаёт mapper по умолчанию.
     *
     * @return void
     */
    public function __construct(
        FeatureFlagRepositoryInterface $repository,
        ?AdminFeatureFlagPresenter $presenter = null,
        ?AdminFeatureFlagErrorMapper $errorMapper = null,
    ) {
        $this->repository = $repository;
        $this->presenter = $presenter ?? new AdminFeatureFlagPresenter();
        $this->errorMapper = $errorMapper ?? new AdminFeatureFlagErrorMapper();
    }

    /**
     * Возвращает список фича-флагов для админского интерфейса.
     *
     * @todo Добавить постраничку
     * @return iterable Результат со списком фича-флагов.
     */
    public function list(): iterable
    {
        return $this->repository->find(
            new FeatureFlagCriteria(
                sort: FeatureFlagSort::CreatedAtDescNameAsc,
            )
        );
    }

    /**
     * Создаёт новый фича-флаг.
     *
     * @param FeatureFlag $feature Описание создаваемой фичи
     *
     * @return FeatureResult
     */
    public function create(FeatureFlag $feature): FeatureResult
    {
        return $this->repository->create($feature);
    }

    /**
     * Обновляет существующий фича-флаг.
     *
     * @param FeatureFlag $feature Обновляемая фича
     *
     * @return FeatureResult
     */
    public function update(FeatureFlag $feature): FeatureResult
    {
        return $this->repository->update($feature);
    }

    /**
     * Удаляет фича-флаг по символьному коду.
     *
     * @todo: Еще рефакторить
     * @param string $code Символьный код фича-флага.
     *
     * @return Result{code: string} Результат удаления.
     */
    public function delete(string $code): Result
    {
        $result = Feature::unRegister($code);

        if (!$result->isSuccess()) {
            $this->errorMapper->appendErrors($result, $result);
            return $result;
        }

        return $result;
    }

    /**
     * Переключает активность фича-флага.
     *
     * @todo: Еще рефакторить
     * @param string $code    Символьный код фичи
     * @param bool   $enabled Целевое состояние активности.
     *
     * @return Result{flag: array<string, mixed>} Результат переключения с подготовленным фича-флагом.
     * @throws ArgumentException При ошибке ORM-запроса.
     * @throws ObjectPropertyException При ошибке чтения ORM-свойств.
     * @throws SystemException При системной ошибке ORM.
     */
    public function toggle(string $code, bool $enabled): Result
    {
        $action = ServiceProvider::getActionFactory()->createFeatureToggle();
        $result = $action->execute($code, $enabled);

        if (!$result->isSuccess()) {
            $this->errorMapper->appendErrors($result, $result);
            return $result;
        }

        return $result;
    }















































    /**
     * Создаёт успешный Result с данными.
     *
     * @param array<string, mixed> $data Данные результата.
     *
     * @return Result Результат с установленными данными.
     */
    private function success(array $data): Result
    {
        return (new Result())->setData($data);
    }




    /**
     * Возвращает локализованное сообщение по коду.
     *
     * @param string $code Код сообщения Loc.
     *
     * @return string Текст сообщения или код, если перевод не найден.
     */
    private function message(string $code): string
    {
        $message = Loc::getMessage($code);

        return is_string($message) ? $message : $code;
    }
}
