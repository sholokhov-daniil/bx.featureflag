<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Mapper;

use DateTimeImmutable;
use InvalidArgumentException;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag as FeatureFlagEntity;
use Sholokhov\Featureflag\Domain\DTO\FeatureStrategyConfiguration;
use Sholokhov\Featureflag\Presentation\Input\FeatureFlagData;

/** Maps normalized presentation input to the domain entity. */
final class FeatureFlagInputMapper
{
    /** @param list<FeatureStrategyConfiguration> $strategies */
    public function toEntity(FeatureFlagData $input, array $strategies): FeatureFlagEntity
    {
        $code = trim($input->code);
        $name = trim($input->name);
        $description = trim($input->description);

        if (strlen($code) > 255 || preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $code) !== 1) {
            throw new InvalidArgumentException('Код флага указан некорректно');
        }
        if ($name === '' || mb_strlen($name) > 255) {
            throw new InvalidArgumentException('Название флага указано некорректно');
        }
        if (mb_strlen($description) > 5000) {
            throw new InvalidArgumentException('Описание флага не должно быть длиннее 5000 символов');
        }
        if ($input->tagId !== null && $input->tagId < 0) {
            throw new InvalidArgumentException('Неправильное значение тега');
        }

        return new FeatureFlagEntity(
            code: $code,
            name: $name,
            description: $description,
            enabled: $input->enabled,
            tagId: $input->tagId !== null && $input->tagId > 0 ? $input->tagId : null,
            removePlannedAt: $this->parseRemovalDate($input->removePlannedAt),
            strategies: $strategies,
        );
    }

    private function parseRemovalDate(string $value): ?DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $value) !== 1) {
            throw new InvalidArgumentException('Плановая дата удаления указана некорректно');
        }

        $date = DateTimeImmutable::createFromFormat('!d.m.Y', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new InvalidArgumentException('Плановая дата удаления указана некорректно');
        }

        return $date;
    }
}
