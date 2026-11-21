<?php

namespace Sholokhov\Featureflag\Http\Controller;

use Sholokhov\Featureflag\Feature;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;

use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\AutoWire\ExactParameter;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Bitrix\Main\Engine\AutoWire\BinderArgumentException;

class PublicFeatureFlag extends Controller
{
    /**
     * @return array[]
     */
    public function configureActions(): array
    {
        return [
            'get' => [
                '-prefilters' => [
                    Authentication::class
                ]
            ]
        ];
    }

    /**
     * @return ExactParameter
     * @throws BinderArgumentException
     */
    public function getPrimaryAutoWiredParameter(): ExactParameter
    {
        return new ExactParameter(
            FeatureFlag::class,
            'feature',
            static fn($className, $code): ?FeatureFlag => is_string($code) ? (Feature::getByCode($code) ?? null) : null,
        );
    }

    /**
     * Возвращает информацию по кешу
     *
     * @param FeatureFlag|null $feature
     * @return array
     */
    public function getAction(?FeatureFlag $feature = null): array
    {
        if ($feature) {
            return [
                'code' => $feature->code,
                'enabled' => $feature->enabled,
            ];
        }

        return [
            'code' => (string)$this->getRequest()->get('code'),
            'enabled' => false
        ];
    }
}