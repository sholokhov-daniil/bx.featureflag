<?php

namespace Sholokhov\Featureflag\Application\Services;

use Bitrix\Main\Result;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\FeatureFlag\Infrastructure\Result\FeatureResult;

/**
 * Контракт сервиса управления фича-флагами в админке.
 */
interface FeatureFlagServiceInterface
{
    /**
     * Возвращает список фича-флагов.
     *
     * @return iterable<FeatureFlag>
     */
    public function list(): iterable;

    /**
     * Создаёт новый фича-флаг.
     *
     * @param FeatureFlag $feature
     *
     * @return FeatureResult
     */
    public function create(FeatureFlag $feature): FeatureResult;

    /**
     * Обновляет существующий фича-флаг.
     *
     * @param FeatureFlag $feature
     *
     * @return FeatureResult
     */
    public function update(FeatureFlag $feature): FeatureResult;

    /**
     * Удаляет фича-флаг.
     *
     * @param string $code
     * @return Result{code: string}
     */
    public function delete(string $code): Result;

    /**
     * Переключает активность фича-флага.
     *
     * @param string $code
     * @param bool $enabled
     * @return Result{flag: array<string, mixed>}
     */
    public function toggle(string $code, bool $enabled): Result;

//    /**
//     * Возвращает список тегов фича-флагов.
//     *
//     * @return Result{items: array<int, array<string, mixed>>}
//     */
//    public function tagList(): Result;
//
//    /**
//     * Создаёт новый тег.
//     *
//     * @param string $name
//     * @return Result{tag: array<string, mixed>}
//     */
//    public function tagCreate(string $name): Result;
//
//    /**
//     * Обновляет существующий тег.
//     *
//     * @param string $id
//     * @param string $name
//     * @return Result{tag: array<string, mixed>}
//     */
//    public function tagUpdate(string $id, string $name): Result;
//
//    /**
//     * Удаляет тег.
//     *
//     * @param string $id
//     * @return Result{id: int}
//     */
//    public function tagDelete(string $id): Result;
//
//    /**
//     * Возвращает список зарегистрированных стратегий доступа.
//     *
//     * @return Result{items: array<int, array<string, mixed>>}
//     */
//    public function strategyList(): Result;
//
//    /**
//     * Возвращает пользовательские настройки отображения списка фича-флагов.
//     *
//     * @return Result{viewOptions: array{displayMode: string}}
//     */
//    public function getViewOptions(): Result;
//
//    /**
//     * Сохраняет пользовательский способ отображения списка фича-флагов.
//     *
//     * @param string $displayMode Код способа отображения.
//     * @return Result{viewOptions: array{displayMode: string}}
//     */
//    public function saveViewOptions(string $displayMode): Result;
}
