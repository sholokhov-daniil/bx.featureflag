<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Http\Controller;


use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Sholokhov\Featureflag\Infrastructure\DI\Factory\FeatureFactory;

class PublicFeatureFlag extends Controller
{
    /**
     * @return array{get: array{'-prefilters': list<class-string<Authentication>>}}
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

    /** @return array{code: string, enabled: bool} */
    public function getAction(): array
    {
        $code = (string)$this->getRequest()->get('code');

        return [
            'code' => $code,
            'enabled' => FeatureFactory::get()->isEnabled($code),
        ];
    }
}
