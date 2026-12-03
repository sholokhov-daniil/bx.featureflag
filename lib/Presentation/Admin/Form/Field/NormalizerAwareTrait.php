<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Admin\Form\Field;

use Closure;

/**
 * Доступные нормализаторы свойства
 */
trait NormalizerAwareTrait
{
    /**
     * Нормализатор данных
     *
     * @var Closure|null
     */
    protected ?Closure $normalizer = null;

    /**
     * Нормализация значения перед валидацией и сохранением
     *
     * @param mixed $value
     * @return mixed
     */
    public function normalizeValue(mixed $value): mixed
    {
        if ($this->normalizer === null) {
            return $value;
        }

        return ($this->normalizer)($value, $this);
    }

    /**
     * Указание нормализатора данных - перед сохранением данных
     *
     * @param Closure $normalizer
     * @return $this
     */
    public function setNormalizer(Closure $normalizer): static
    {
        $this->normalizer = $normalizer;
        return $this;
    }
}