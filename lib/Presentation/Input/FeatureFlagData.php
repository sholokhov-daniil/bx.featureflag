<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Input;

/**
 * Общие входные данные для создания флага в слое представления.
 *
 * Объект используют оба адаптера представления: HTTP-запрос преобразуется в
 * экземпляр этого класса, и публичный API принимает его же для регистрации.
 * Это DTO слоя представления, а не доменная сущность. Сам объект только
 * хранит переданные значения и не выполняет их проверку или нормализацию.
 * Фабрика проверяет настройки стратегий, mapper проверяет остальные поля и
 * преобразует данные в доменную сущность {@see \Sholokhov\Featureflag\Domain\Entity\FeatureFlag}.
 *
 * Объект неизменяемый: после создания его свойства нельзя переназначить.
 *
 * @see \Sholokhov\Featureflag\Presentation\Http\Request\RequestFeatureFlag::toInput()
 * @see \Sholokhov\Featureflag\Presentation\Facade\FeatureInterface::register()
 * @see \Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagFactory::create()
 * @see \Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagInputMapper::toEntity()
 */
readonly class FeatureFlagData
{
    /**
     * Создаёт DTO с настройками нового флага.
     *
     * Значения сохраняются как переданы. Проверки и преобразования происходят
     * позднее при подготовке доменной сущности.
     *
     * @param string $code Обязательный уникальный код флага для поиска и проверок доступности.
     *     После удаления пробелов по краям должен содержать не более 255 символов:
     *     латинскую букву или цифру в начале, затем латинские буквы, цифры, точку,
     *     дефис или подчёркивание.
     * @param string $name Обязательное название флага для отображения. После удаления
     *     пробелов по краям не должно быть пустым и должно содержать не более 255 символов.
     * @param bool $enabled Обязательное начальное общее состояние флага: true — включён,
     *     false — выключен. Дополнительные стратегии доступа могут ограничивать
     *     доступность включённого флага.
     * @param string $description Описание назначения флага. По умолчанию пустое;
     *     после удаления пробелов по краям допускается не более 5000 символов.
     * @param int|null $tagId ID тега для связи с флагом. По умолчанию null; null или 0
     *     означает, что тег не задан, отрицательное значение недопустимо.
     * @param string $removePlannedAt Плановая дата удаления в формате ДД.ММ.ГГГГ,
     *     например 31.12.2026. По умолчанию пустая строка, которая означает, что дата
     *     не задана; непустое значение должно быть корректной календарной датой.
     * @param list<array{type: string, config: array<string, mixed>}> $strategies
     *     Список стратегий ограничения доступа. По умолчанию пустой. type — идентификатор
     *     зарегистрированной и доступной стратегии, config — её настройки. Пустой список
     *     означает, что стратегии не заданы. Фабрика проверяет типы стратегий и
     *     нормализует их конфигурации.
     */
    public function __construct(
        public string $code,
        public string $name,
        public bool $enabled,
        public string $description = '',
        public ?int $tagId = null,
        public string $removePlannedAt = '',
        public array $strategies = [],
    ) {
    }
}
