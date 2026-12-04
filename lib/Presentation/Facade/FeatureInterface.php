<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Facade;

use Bitrix\Main\Result;
use RuntimeException;
use Sholokhov\Featureflag\Presentation\Input\FeatureFlagData;
use Throwable;

/**
 * Публичный контракт для проверки доступности, регистрации и удаления фича-флагов.
 *
 * После подключения модуля через Bitrix\Main\Loader::includeModule('sholokhov.featureflag')
 * предоставляется фабрикой Sholokhov\Featureflag\Infrastructure\DI\Factory\FeatureFactory.
 * Конкретная реализация выбирается при регистрации сервисов модуля.
 *
 * Доступность определяется для текущего запроса: учитываются общее состояние флага,
 * применимые PHP-правила и сохранённые стратегии доступа. Ошибка проверки трактуется
 * как недоступность флага и записывается через AddMessage2Log с источником
 * sholokhov.featureflag. Методы register() и unregister() возвращают ошибки
 * операции в объекте результата Битрикс.
 *
 * Пример использования после подключения ядра Битрикс:
 * ```php
 * use Bitrix\Main\Loader;
 * use Sholokhov\Featureflag\Infrastructure\DI\Factory\FeatureFactory;
 *
 * if (!Loader::includeModule('sholokhov.featureflag')) {
 *     throw new \RuntimeException('Модуль sholokhov.featureflag не установлен');
 * }
 *
 * if (FeatureFactory::get()->isEnabled('crm.application.v2')) {
 *     // Показать новую карточку заявки.
 * }
 * ```
 *
 * @see FeatureFlagData Входные данные для программной регистрации флага.
 */
interface FeatureInterface
{
    /**
     * Проверяет, доступен ли флаг в текущем запросе.
     *
     * Флаг доступен, если он существует, включён и все применимые PHP-правила
     * разрешают доступ. Если настроены стратегии доступа, дополнительно требуется
     * разрешение хотя бы одной из них. Без правил и стратегий достаточно
     * включённого состояния флага.
     *
     * Отсутствующий или выключенный флаг даёт false. Исключения при проверке
     * перехватываются, записываются в журнал и также приводят к false.
     *
     * @param string $code Уникальный символьный код флага.
     * @return bool true, если флаг доступен; false, если недоступен или проверка завершилась ошибкой.
     */
    public function isEnabled(string $code): bool;

    /**
     * Проверяет, недоступен ли флаг в текущем запросе.
     *
     * Возвращает отрицание isEnabled(): отсутствующий флаг или ошибка проверки
     * также дают true. Сохранённое состояние флага не изменяется.
     *
     * @param string $code Уникальный символьный код флага.
     * @return bool true, если флаг недоступен или проверка завершилась ошибкой.
     * @see self::isEnabled()
     */
    public function isDisabled(string $code): bool;

    /**
     * Выполняет одну из двух функций в зависимости от доступности флага.
     *
     * При true от isEnabled() вызывается $enabled, при false — $disabled,
     * в том числе если флаг отсутствует или проверка завершилась ошибкой.
     * Выбранная функция вызывается один раз, без аргументов. Её возвращаемое
     * значение игнорируется, а исключения передаются вызывающему коду.
     *
     * @param string $code Уникальный символьный код флага.
     * @param callable(): mixed $enabled Функция для доступного флага.
     * @param callable(): mixed $disabled Функция для недоступного флага.
     * @return void
     * @throws Throwable Если выбранная функция выбрасывает исключение.
     * @see self::isEnabled()
     */
    public function when(string $code, callable $enabled, callable $disabled): void;

    /**
     * Прерывает выполнение исключением, если флаг недоступен.
     *
     * Используется как предварительное условие перед выполнением операции.
     * Отсутствующий флаг и ошибка проверки также приводят к RuntimeException.
     * Если флаг доступен, метод завершается без возвращаемого значения.
     *
     * @param string $code Уникальный символьный код флага.
     * @return void
     * @throws RuntimeException Если isEnabled() возвращает false.
     * @see self::isEnabled()
     */
    public function require(string $code): void;

    /**
     * Проверяет, доступен ли хотя бы один флаг из списка.
     *
     * Флаги проверяются по порядку через isEnabled(). При первом true проверка
     * прекращается. Отсутствующий флаг или ошибка его проверки не препятствуют
     * проверке следующих кодов. Для пустого списка возвращает false.
     *
     * @param list<string> $codes Уникальные символьные коды проверяемых флагов.
     * @return bool true, если хотя бы один флаг доступен; иначе false.
     * @see self::isEnabled()
     */
    public function any(array $codes): bool;

    /**
     * Проверяет, доступны ли все флаги из списка.
     *
     * Флаги проверяются по порядку через isEnabled(). При первом false проверка
     * прекращается, в том числе если флаг отсутствует или проверка завершилась
     * ошибкой. Для пустого списка возвращает true.
     *
     * @param list<string> $codes Уникальные символьные коды проверяемых флагов.
     * @return bool true, если все флаги доступны или список пуст; иначе false.
     * @see self::isEnabled()
     */
    public function all(array $codes): bool;

    /**
     * Регистрирует новый флаг в базе данных.
     *
     * Создаёт запись с настройками из $input. Существующая запись не обновляется:
     * повторная регистрация с занятым кодом возвращает ошибку. Вызывайте метод
     * при добавлении флага, например в миграции, а не при каждом запросе страницы.
     *
     * Успех проверяется через isSuccess(). При успехе getData() содержит
     * массив ['feature' => FeatureFlag] с сохранённой сущностью флага. Сообщения об ошибках
     * доступны через getErrorMessages(), объекты ошибок — через getErrors().
     * Ошибки настройки стратегий добавляются в результат; остальные исключения
     * дополнительно записываются в журнал. Исключения операции перехватываются.
     *
     * Пример после подключения модуля:
     * ```php
     * use Sholokhov\Featureflag\Presentation\Input\FeatureFlagData;
     *
     * $result = \Sholokhov\Featureflag\Infrastructure\DI\Factory\FeatureFactory::get()->register(new FeatureFlagData(
     *     code: 'crm.application.v2',
     *     name: 'Новая карточка заявки',
     *     enabled: false,
     * ));
     *
     * if (!$result->isSuccess()) {
     *     throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
     * }
     *
     * $feature = $result->getData()['feature'];
     * echo $feature->code;
     * ```
     *
     * @param FeatureFlagData $input Код, название, состояние и дополнительные настройки нового флага.
     * @return Result Результат регистрации с сущностью FeatureFlag либо ошибками операции.
     * @see self::unregister()
     */
    public function register(FeatureFlagData $input): Result;

    /**
     * Отменяет регистрацию флага, удаляя его запись и сохранённые настройки.
     *
     * Удаляет флаг по коду, например при откате миграции. После удаления
     * isEnabled() для этого кода возвращает false. Отсутствующий флаг,
     * в том числе при повторном удалении, возвращает ошибку операции.
     *
     * Успех проверяется через isSuccess(). При успехе getData() содержит
     * массив ['feature' => FeatureFlag] с удалённой сущностью флага. Сообщения об ошибках
     * доступны через getErrorMessages(), объекты ошибок — через getErrors().
     * Исключения операции перехватываются, записываются в журнал и добавляются
     * в результат. Уже сохранённый ответ JavaScript API в браузере не сбрасывается.
     *
     * Пример после подключения модуля:
     * ```php
     * $result = \Sholokhov\Featureflag\Infrastructure\DI\Factory\FeatureFactory::get()->unregister('crm.application.v2');
     *
     * if (!$result->isSuccess()) {
     *     throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
     * }
     *
     * $feature = $result->getData()['feature'];
     * echo $feature->code;
     * ```
     *
     * @param string $code Уникальный символьный код удаляемого флага.
     * @return Result Результат удаления с сущностью FeatureFlag либо ошибками операции.
     * @see self::register()
     */
    public function unregister(string $code): Result;
}
