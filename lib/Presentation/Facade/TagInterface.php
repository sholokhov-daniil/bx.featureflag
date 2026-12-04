<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Facade;

use Bitrix\Main\Result;
use Sholokhov\Featureflag\Domain\Entity\Tag;

/**
 * Публичный контракт для получения и управления тегами фича-флагов.
 *
 * После подключения модуля через Bitrix\Main\Loader::includeModule('sholokhov.featureflag')
 * предоставляется фабрикой Sholokhov\Featureflag\Infrastructure\DI\Factory\TagFactory. Конкретная реализация
 * выбирается при регистрации сервисов модуля. Ошибки получения сервиса из фабрики
 * передаются вызывающему коду.
 *
 * Каждый метод возвращает Bitrix\Main\Result. Проверяйте isSuccess() перед
 * обращением к getData(); сообщения об ошибках доступны через getErrorMessages(),
 * объекты ошибок — через getErrors(). Исключения при выполнении операций
 * перехватываются, записываются через AddMessage2Log с источником
 * sholokhov.featureflag и добавляются в результат как ошибки.
 *
 * При успешном чтении или сохранении тег представлен сущностью Tag. Её методы
 * getId(), getName() и getSort() возвращают ID, название и значение сортировки.
 * Изменение этой сущности само по себе не сохраняет изменения в базе данных.
 * Теги группируют флаги и не влияют на их доступность.
 *
 * Пример использования после подключения ядра Битрикс:
 * ```php
 * use Bitrix\Main\Loader;
 * use Sholokhov\Featureflag\Infrastructure\DI\Factory\TagFactory;
 *
 * if (!Loader::includeModule('sholokhov.featureflag')) {
 *     throw new \RuntimeException('Модуль sholokhov.featureflag не установлен');
 * }
 *
 * $result = TagFactory::get()->create('CRM');
 *
 * if (!$result->isSuccess()) {
 *     throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
 * }
 *
 * $tag = $result->getData()['tag'];
 * echo $tag->getId();
 * ```
 *
 * @see Tag Сущность тега, возвращаемая при успешной операции.
 */
interface TagInterface
{
    /**
     * Возвращает список сохранённых тегов с возможностью постраничного чтения.
     *
     * Теги упорядочены по возрастанию сортировки, затем названия и ID.
     * Без $limit возвращаются все теги, начиная с нулевого смещения. Для страницы
     * задайте положительный $limit и неотрицательный $offset. Положительное
     * смещение без ограничения недопустимо.
     *
     * При успехе getData() содержит ['tags' => list<Tag>]. Если подходящих
     * записей нет или смещение выходит за конец списка, массив тегов пуст.
     * Некорректные параметры и ошибки чтения возвращаются как ошибки результата.
     *
     * Пример после подключения модуля:
     * ```php
     * $result = \Sholokhov\Featureflag\Infrastructure\DI\Factory\TagFactory::get()->list(limit: 20, offset: 0);
     *
     * if (!$result->isSuccess()) {
     *     throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
     * }
     *
     * foreach ($result->getData()['tags'] as $tag) {
     *     echo $tag->getName();
     * }
     * ```
     *
     * @param int|null $limit Максимальное число тегов; null — без ограничения, иначе больше нуля.
     * @param int $offset Количество пропускаемых тегов; не меньше нуля, положительное значение требует $limit.
     * @return Result Результат с массивом тегов или ошибками операции.
     * @see self::get()
     */
    public function list(?int $limit = null, int $offset = 0): Result;

    /**
     * Находит тег по его числовому идентификатору.
     *
     * При успехе getData() содержит ['tag' => Tag|null]. Отсутствие тега
     * не считается ошибкой: результат успешен и значение 'tag' равно null.
     * Неположительный ID и ошибки чтения возвращаются как ошибки результата.
     *
     * Пример после подключения модуля:
     * ```php
     * $result = \Sholokhov\Featureflag\Infrastructure\DI\Factory\TagFactory::get()->get(7);
     *
     * if (!$result->isSuccess()) {
     *     throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
     * }
     *
     * $tag = $result->getData()['tag'];
     * if ($tag !== null) {
     *     echo $tag->getName();
     * }
     * ```
     *
     * @param int $id Положительный ID искомого тега.
     * @return Result Результат с сущностью Tag, null при отсутствии тега либо ошибками операции.
     * @see self::list()
     */
    public function get(int $id): Result;

    /**
     * Создаёт новый тег с указанным названием.
     *
     * Пробельные символы по краям названия удаляются. После этого название
     * не должно быть пустым или содержать более 255 символов. Название должно
     * быть уникальным; повторное создание не обновляет существующий тег и
     * возвращает ошибку. Начальное значение сортировки — 500.
     *
     * При успехе getData() содержит ['tag' => Tag] с сохранённой сущностью
     * и присвоенным ID. Некорректное или занятое название и ошибки сохранения
     * возвращаются как ошибки результата. ID тега можно передать в tagId
     * при регистрации флага через FeatureFlagData.
     *
     * Пример после подключения модуля:
     * ```php
     * $result = \Sholokhov\Featureflag\Infrastructure\DI\Factory\TagFactory::get()->create('CRM');
     *
     * if (!$result->isSuccess()) {
     *     throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
     * }
     *
     * $tag = $result->getData()['tag'];
     * echo $tag->getId();
     * ```
     *
     * @param string $name Название нового тега, от 1 до 255 символов после обрезки по краям.
     * @return Result Результат создания с сохранённой сущностью Tag либо ошибками операции.
     * @see self::rename()
     * @see \Sholokhov\Featureflag\Presentation\Input\FeatureFlagData
     */
    public function create(string $name): Result;

    /**
     * Изменяет название существующего тега по ID.
     *
     * Пробельные символы по краям удаляются; полученное название должно
     * содержать от 1 до 255 символов и не должно принадлежать другому тегу.
     * Если после обрезки название не изменилось, возвращается существующий тег
     * без обновления записи. ID, сортировка и связи с флагами сохраняются.
     *
     * При успехе getData() содержит ['tag' => Tag] с актуальной сущностью.
     * Отсутствующий тег, неположительный ID, некорректное или занятое название
     * и ошибки сохранения возвращаются как ошибки результата.
     *
     * Пример после подключения модуля:
     * ```php
     * $result = \Sholokhov\Featureflag\Infrastructure\DI\Factory\TagFactory::get()->rename(7, 'Каталог');
     *
     * if (!$result->isSuccess()) {
     *     throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
     * }
     *
     * $tag = $result->getData()['tag'];
     * echo $tag->getName();
     * ```
     *
     * @param int $id Положительный ID изменяемого тега.
     * @param string $name Новое название, от 1 до 255 символов после обрезки по краям.
     * @return Result Результат изменения с сущностью Tag либо ошибками операции.
     * @see self::create()
     */
    public function rename(int $id, string $name): Result;

    /**
     * Удаляет тег по ID и снимает его связи с флагами.
     *
     * У связанных флагов tagId устанавливается в null; сами флаги и их
     * настройки сохраняются. Снятие связей и удаление тега выполняются в одной
     * транзакции. При ошибке в транзакции выполняется откат.
     *
     * При успехе getData() содержит ['id' => int] с ID удалённого тега.
     * Отсутствующий тег, в том числе при повторном удалении, неположительный ID
     * и ошибки операции возвращаются как ошибки результата.
     *
     * Пример после подключения модуля:
     * ```php
     * $result = \Sholokhov\Featureflag\Infrastructure\DI\Factory\TagFactory::get()->delete(7);
     *
     * if (!$result->isSuccess()) {
     *     throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
     * }
     *
     * $deletedId = $result->getData()['id'];
     * ```
     *
     * @param int $id Положительный ID удаляемого тега.
     * @return Result Результат удаления с ID тега либо ошибками операции.
     * @see self::get()
     */
    public function delete(int $id): Result;
}
