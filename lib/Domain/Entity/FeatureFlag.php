<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Domain\Entity;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Доменная сущность фича-флага.
 *
 * Представляет функциональный переключатель с уникальным символьным
 * кодом, названием, описанием и глобальным состоянием активности.
 *
 * Инкапсулирует изменение состояния флага и предоставляет
 * доступ к его основным характеристикам.
 *
 * Сущность не зависит от способа хранения данных и не выполняет
 * операции с базой данных.
 */
final class FeatureFlag
{
    private string $code;
    private string $name;
    private string $description;
    private bool $enabled;
    private ?int $tagId;
    private ?DateTimeImmutable $removePlannedAt;
    /** @var list<array{type: string, config: array<string, mixed>}> */
    private array $strategies;

    /**
     * Создаёт экземпляр фича-флага.
     *
     * @param string    $code            Уникальный символьный код флага.
     * @param string    $name            Название флага.
     * @param string    $description     Описание назначения флага.
     * @param bool      $enabled         Глобальное состояние активности флага.
     * @param ?int      $tagId           Принадлежность фичи к тегу
     * @param ?DateTimeImmutable $removePlannedAt Дата планового удаления фичи
     * @param array     $strategies      Стратегии доступноси фичи
     */
    public function __construct(
        string $code,
        string $name,
        string $description,
        bool $enabled,
        ?int $tagId = null,
        ?DateTimeImmutable $removePlannedAt = null,
        array $strategies = [],
    ) {
        $this->code = trim($code);
        $this->name = trim($name);
        $this->description = trim($description);
        $this->enabled = $enabled;
        $this->tagId = $tagId;
        $this->removePlannedAt = $removePlannedAt;
        $this->strategies = $this->normalizeStrategies($strategies);
        $this->assertValidCode($this->code);
        $this->assertValidText($this->name, 255, 'Feature name');
        $this->assertValidText($this->description, 5000, 'Feature description', allowEmpty: true);

        if ($tagId !== null && $tagId < 1) {
            throw new InvalidArgumentException('Tag ID must be a positive integer');
        }
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getTagId(): ?int
    {
        return $this->tagId;
    }

    public function getRemovePlannedAt(): ?DateTimeImmutable
    {
        return $this->removePlannedAt;
    }

    /** @return list<array{type: string, config: array<string, mixed>}> */
    public function getStrategies(): array
    {
        return $this->strategies;
    }

    public function enable(): void
    {
        $this->enabled = true;
    }

    public function disable(): void
    {
        $this->enabled = false;
    }

    public function assignTag(?int $tagId): void
    {
        if ($tagId !== null && $tagId < 1) {
            throw new InvalidArgumentException('Tag ID must be a positive integer');
        }

        $this->tagId = $tagId;
    }

    private function assertValidCode(string $code): void
    {
        if ($code === '' || strlen($code) > 255 || preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $code) !== 1) {
            throw new InvalidArgumentException('Feature code is invalid');
        }
    }

    private function assertValidText(string $value, int $maxLength, string $field, bool $allowEmpty = false): void
    {
        if ((!$allowEmpty && trim($value) === '') || mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException($field . ' is invalid');
        }
    }

    /** @param array<mixed> $strategies @return list<array{type: string, config: array<string, mixed>}> */
    private function normalizeStrategies(array $strategies): array
    {
        $normalized = [];

        foreach ($strategies as $strategy) {
            if (!is_array($strategy)) {
                throw new InvalidArgumentException('Feature access strategy is invalid');
            }

            $type = trim((string)($strategy['type'] ?? ''));
            $config = $strategy['config'] ?? [];
            if ($type === '' || !is_array($config)) {
                throw new InvalidArgumentException('Feature access strategy is invalid');
            }

            $normalized[] = [
                'type' => $type,
                'config' => $config,
            ];
        }

        return $normalized;
    }
}
