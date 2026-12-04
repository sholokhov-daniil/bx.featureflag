<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Application\Services;

use InvalidArgumentException;
use Sholokhov\Featureflag\Application\Port\UserOptionsRepositoryInterface;

final readonly class ViewOptionsService
{
    private const string VIEW_OPTIONS_CATEGORY = 'sholokhov.featureflag';
    private const string VIEW_OPTIONS_NAME = 'admin_list_view';
    private const string DISPLAY_MODE_SPLIT = 'split';
    private const string DISPLAY_MODE_CARDS = 'cards';
    private const string DISPLAY_MODE_TABLE = 'table';

    public function __construct(private UserOptionsRepositoryInterface $options)
    {
    }

    /** @return array{viewOptions: array{displayMode: string}} */
    public function getViewOptions(): array
    {
        $stored = $this->options->get(self::VIEW_OPTIONS_CATEGORY, self::VIEW_OPTIONS_NAME);
        $displayMode = is_array($stored)
            ? $this->normalizeDisplayMode((string)($stored['displayMode'] ?? '')) ?? self::DISPLAY_MODE_SPLIT
            : self::DISPLAY_MODE_SPLIT;

        return ['viewOptions' => ['displayMode' => $displayMode]];
    }

    /** @return array{viewOptions: array{displayMode: string}} */
    public function saveViewOptions(string $displayMode): array
    {
        $displayMode = $this->normalizeDisplayMode($displayMode)
            ?? throw new InvalidArgumentException('Invalid feature flag display mode');

        $this->options->save(
            self::VIEW_OPTIONS_CATEGORY,
            self::VIEW_OPTIONS_NAME,
            ['displayMode' => $displayMode],
        );

        return ['viewOptions' => ['displayMode' => $displayMode]];
    }

    private function normalizeDisplayMode(string $displayMode): ?string
    {
        return match ($displayMode) {
            self::DISPLAY_MODE_SPLIT, self::DISPLAY_MODE_CARDS, self::DISPLAY_MODE_TABLE => $displayMode,
            default => null,
        };
    }
}
