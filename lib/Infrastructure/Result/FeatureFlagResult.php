<?php

declare(strict_types=1);

namespace Sholokhov\FeatureFlag\Infrastructure\Result;

use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;

/**
 * Результат работы операции над фича-флагом
 */
class FeatureFlagResult
{
    private ?FeatureFlag $feature = null;

    /**
     * Установка созданного фича-флага
     *
     * @param FeatureFlag $feature
     *
     * @return $this
     */
    public function setFeature(FeatureFlag $feature): static
    {
        $this->feature = $feature;
        return $this;
    }

    /**
     * Возвращает созданный фича-флаг
     *
     * @return FeatureFlag|null
     */
    public function getFeature(): ?FeatureFlag
    {
        return $this->feature;
    }
}