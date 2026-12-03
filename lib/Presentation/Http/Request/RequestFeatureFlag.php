<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Request;

use Bitrix\Main\HttpRequest;
use Bitrix\Main\Validation\Rule\Length;
use Bitrix\Main\Validation\Rule\InArray;
use Bitrix\Main\Validation\Rule\Min;
use Bitrix\Main\Validation\Rule\NotEmpty;
use Bitrix\Main\Validation\Rule\RegExp;
use InvalidArgumentException;
use Sholokhov\Featureflag\Presentation\Http\Request\Normalizer\EnabledValueNormalizer;
use Sholokhov\Featureflag\Presentation\Input\FeatureFlagData;

/** HTTP input DTO. It is deliberately separate from the domain entity. */
final readonly class RequestFeatureFlag
{
    /** @param array<mixed> $strategies */
    public function __construct(
        #[NotEmpty(errorMessage: 'Не заполнен код флага')]
        #[RegExp('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', errorMessage: 'Код флага может содержать только буквы, цифры, ".", "_" и "-"')]
        #[Length(max: 255, errorMessage: 'Код флага не должен быть длиннее 255 символов')]
        public string $code,
        #[NotEmpty(errorMessage: 'Не заполнено название флага')]
        #[Length(max: 255, errorMessage: 'Название флага не должно быть длиннее 255 символов')]
        public string $name,
        #[Length(max: 5000, errorMessage: 'Описание флага не должно быть длиннее 5000 символов')]
        public string $description,
        #[InArray([true, false], strict: true, errorMessage: 'Неправильное значение поля активности')]
        public ?bool $enabled,
        #[Min(min: 0, errorMessage: 'Неправильное значение тега')]
        public int $tagId,
        public string $removePlannedAt,
        public array $strategies = [],
    ) {
    }

    public static function fromRequest(HttpRequest $request): self
    {
        $tagIdValue = trim((string)$request->get('tagId'));
        $tagId = $tagIdValue === '' ? 0 : filter_var($tagIdValue, FILTER_VALIDATE_INT);
        if ($tagId === false || ($tagIdValue !== '' && $tagId < 1)) {
            $tagId = -1;
        }
        $enabled = EnabledValueNormalizer::normalize($request->get('enabled'));

        return new self(
            code: trim((string)$request->get('code')),
            name: trim((string)$request->get('name')),
            description: trim((string)$request->get('description')),
            enabled: $enabled,
            tagId: $tagId,
            removePlannedAt: trim((string)$request->get('removePlannedAt')),
            strategies: (array)$request->get('strategies'),
        );
    }

    public function toInput(): FeatureFlagData
    {
        return new FeatureFlagData(
            code: $this->code,
            name: $this->name,
            description: $this->description,
            enabled: $this->enabled ?? throw new InvalidArgumentException('Неправильное значение поля активности'),
            tagId: $this->tagId === 0 ? null : $this->tagId,
            removePlannedAt: $this->removePlannedAt,
            strategies: $this->strategies,
        );
    }
}
