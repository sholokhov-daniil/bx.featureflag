<?php

namespace Sholokhov\Featureflag\Presentation\Http\Compatibility;

use Sholokhov\Featureflag\Presentation\Http\Compatibility\FeatureFlagPayload;
use Sholokhov\Featureflag\Presentation\Http\Validation\StrategyConfigurationValidator;

use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\Result;
use Bitrix\Main\Validation\ValidationService;

/**
 * @deprecated Compatibility validator for the legacy FeatureFlagPayload API.
 */
class FlagValidator
{
    /**
     * Произвести валидацию флага
     *
     * @param FeatureFlagPayload $flag
     * @return Result
     */
    public function validate(FeatureFlagPayload $flag): Result
    {
        /** @var ValidationService $validator */
        $validator = ServiceLocator::getInstance()->get('main.validation.service');
        $result = $validator->validate($flag);

        $strategyResult = (new StrategyConfigurationValidator(ServiceLocator::getInstance()->get(\Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyRegistryInterface::class)))
            ->validateBulk($flag->strategies);
        if (!$strategyResult->isSuccess()) {
            $result->addErrors($strategyResult->getErrors());
        } else {
            $normalizedStrategies = $strategyResult->getData()['strategies'] ?? [];
            if (is_array($normalizedStrategies)) {
                $flag->strategies = $normalizedStrategies;
            }
        }

        return $result;
    }
}
