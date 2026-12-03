<?php

namespace Sholokhov\Featureflag\Presentation\Http\Controller;


use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\ActionFilter\Authentication;
use Sholokhov\Featureflag\Presentation\Facade\Feature;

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

    public function getAction(): array
    {
        $code = (string)$this->getRequest()->get('code');

        return [
            'code' => $code,
            'enabled' => Feature::isEnabled($code),
        ];
    }
}
