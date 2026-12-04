<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Infrastructure\DI\Factory;

use Sholokhov\Featureflag\Bootstrap\ModuleServices;
use Sholokhov\Featureflag\Presentation\Facade\FeatureInterface;

/**
 * Точка входа в публичный PHP API, привязанная к контейнеру Битрикс.
 *
 * После подключения модуля экспортируется как Sholokhov\Featureflag\Infrastructure\DI\Factory\FeatureFactory.
 * Возвращает сервис по контракту Presentation, не раскрывая его реализацию.
 * Сам сервис получает зависимости через конструктор и не использует локатор.
 */
final class FeatureFactory
{
    /**
     * Возвращает готовый сервис из контейнера; повторно его не конструирует.
     *
     * Модуль должен быть предварительно подключён через Loader::includeModule().
     * Ошибки разрешения зависимостей передаются вызывающему коду: они относятся
     * к настройке приложения, а не к результату операции над флагом.
     *
     * @return FeatureInterface Настроенный сервис проверки и управления флагами.
     * @throws \Bitrix\Main\ObjectNotFoundException
     * @throws \Bitrix\Main\DI\Exception\ServiceNotFoundException
     * @throws \Bitrix\Main\DI\Exception\CircularDependencyException
     */
    public static function get(): FeatureInterface
    {
        return ModuleServices::get(FeatureInterface::class);
    }
}
