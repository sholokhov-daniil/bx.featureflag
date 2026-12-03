<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Presentation\Validation;

use Bitrix\Main\Error;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyRegistryInterface;

/** Validates strategy input and returns explicit normalized strategies. */
final readonly class StrategyConfigurationValidator
{
    public function __construct(private StrategyRegistryInterface $registry)
    {
    }

    /** @param array<string, mixed> $input @return array{type: string, config: array<string, mixed>} */
    public function validate(array $input): array
    {
        $type = $input['type'] ?? null;
        $config = array_key_exists('config', $input) ? $input['config'] : [];

        if (!is_string($type) || trim($type) === '') {
            throw $this->error('Не выбран тип стратегии доступа');
        }
        if (!is_array($config)) {
            throw $this->error('Некорректная конфигурация стратегии доступа');
        }

        $type = trim($type);
        $definition = $this->registry->get($type);
        if ($definition === null) {
            throw $this->error("Стратегия `{$type}` не зарегистрирована");
        }

        $availability = $definition->getAvailability();
        if (!$availability->isAvailable()) {
            $reason = $availability->getReason();
            throw $this->error($reason !== '' ? $reason : "Стратегия `{$type}` недоступна");
        }

        return ['type' => $type, 'config' => $definition->normalizeConfig($config)];
    }

    /** @param array<mixed> $inputs @return list<array{type: string, config: array<string, mixed>}> */
    public function validateBulk(array $inputs): array
    {
        $normalized = [];
        $errors = [];

        foreach ($inputs as $input) {
            try {
                if (!is_array($input)) {
                    throw $this->error('Некорректная стратегия доступа');
                }
                $normalized[] = $this->validate($input);
            } catch (InvalidStrategyConfiguration $exception) {
                array_push($errors, ...$exception->getErrors());
            }
        }

        if ($errors !== []) {
            throw new InvalidStrategyConfiguration($errors);
        }

        return $normalized;
    }

    private function error(string $message): InvalidStrategyConfiguration
    {
        return new InvalidStrategyConfiguration([new Error($message, '', ['field' => 'strategies'])]);
    }
}
