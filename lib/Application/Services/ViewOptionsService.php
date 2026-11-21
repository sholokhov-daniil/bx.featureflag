<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Services;

use Bitrix\Main\Error;
use Bitrix\Main\Result;

class ViewOptionsService
{
    /**
     * Возвращает пользовательские настройки отображения списка фича-флагов.
     *
     * @return Result{viewOptions: array{displayMode: string}}
     */
    public function getViewOptions(): Result
    {
        return $this->success([
            'viewOptions' => [
                'displayMode' => $this->getStoredDisplayMode(),
            ],
        ]);
    }

    /**
     * Сохраняет пользовательский способ отображения списка фича-флагов.
     *
     * @param string $displayMode Код способа отображения.
     *
     * @return Result{viewOptions: array{displayMode: string}}
     */
    public function saveViewOptions(string $displayMode): Result
    {
        $displayMode = $this->normalizeDisplayMode($displayMode);
        if ($displayMode === null) {
            return (new Result)->addError(new Error('Некорректный способ отображения списка фича-флагов'));
        }

        \CUserOptions::SetOption(
            self::VIEW_OPTIONS_CATEGORY,
            self::VIEW_OPTIONS_NAME,
            [
                'displayMode' => $displayMode,
            ],
        );

        return $this->success([
            'viewOptions' => [
                'displayMode' => $displayMode,
            ],
        ]);
    }

    /**
     * Возвращает сохранённый пользовательский способ отображения.
     *
     * @return string
     */
    private function getStoredDisplayMode(): string
    {
        $options = \CUserOptions::GetOption(
            self::VIEW_OPTIONS_CATEGORY,
            self::VIEW_OPTIONS_NAME,
            []
        );

        if (!is_array($options)) {
            return self::DISPLAY_MODE_CARDS;
        }

        return $this->normalizeDisplayMode((string)($options['displayMode'] ?? '')) ?? self::DISPLAY_MODE_CARDS;
    }

    /**
     * Нормализует код способа отображения списка.
     *
     * @param string $displayMode Исходный код способа отображения.
     *
     * @return string|null Нормализованный код или null.
     */
    private function normalizeDisplayMode(string $displayMode): ?string
    {
        return match ($displayMode) {
            self::DISPLAY_MODE_CARDS,
            self::DISPLAY_MODE_TABLE => $displayMode,
            default => null,
        };
    }
}