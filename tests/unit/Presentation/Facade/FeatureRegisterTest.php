<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Presentation\Facade;

use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\Result;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sholokhov\Featureflag\Application\Services\FeatureAccessStrategyValidator;
use Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Strategy\StrategyRegistryInterface as RuntimeStrategyRegistry;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyRegistryInterface as AdminStrategyRegistry;
use Sholokhov\Featureflag\Presentation\Facade\Feature;
use Sholokhov\Featureflag\Presentation\Facade\FeatureFlagInput;
use Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagFactory;
use Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagInputMapper;
use Sholokhov\Featureflag\Presentation\Validation\StrategyConfigurationValidator;

#[RunTestsInSeparateProcesses]
final class FeatureRegisterTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__ . '/../../../fixtures/BitrixFacadeStubs.php';
    }

    public function testSuccessfulRegistrationReturnsThePersistedFeature(): void
    {
        $created = new FeatureFlag('checkout.v2', 'Saved name', 'Saved description', true, createdBy: 42);
        $repository = $this->createStub(FeatureFlagRepositoryInterface::class);
        $repository->method('create')->willReturn($created);
        $this->configureServices($repository);

        $result = Feature::register(new FeatureFlagInput('checkout.v2', 'Original name', false));

        self::assertSame(Result::class, get_class($result));
        self::assertTrue($result->isSuccess());
        self::assertSame($created, $result->getData()['feature']);
        self::assertSame(42, $result->getData()['feature']->createdBy);
    }

    public function testInvalidStrategyReturnsValidationErrorsWithoutAFeature(): void
    {
        $this->configureServices($this->createStub(FeatureFlagRepositoryInterface::class));

        $result = Feature::register(new FeatureFlagInput('checkout.v2', 'Checkout', false, strategies: [
            ['type' => 'unknown', 'config' => []],
        ]));

        self::assertFalse($result->isSuccess());
        self::assertSame(['Стратегия `unknown` не зарегистрирована'], $result->getErrorMessages());
        self::assertArrayNotHasKey('feature', $result->getData());
    }

    public function testPersistenceErrorIsReturnedWithoutAFeature(): void
    {
        $repository = $this->createStub(FeatureFlagRepositoryInterface::class);
        $repository->method('create')->willThrowException(new RuntimeException('Storage unavailable'));
        $this->configureServices($repository);

        $result = Feature::register(new FeatureFlagInput('checkout.v2', 'Checkout', false));

        self::assertFalse($result->isSuccess());
        self::assertSame(['Storage unavailable'], $result->getErrorMessages());
        self::assertArrayNotHasKey('feature', $result->getData());
    }

    private function configureServices(FeatureFlagRepositoryInterface $repository): void
    {
        $locator = ServiceLocator::getInstance();
        $locator->set(FeatureFlagFactory::class, new FeatureFlagFactory(
            new StrategyConfigurationValidator($this->createStub(AdminStrategyRegistry::class)),
            new FeatureFlagInputMapper(),
        ));
        $locator->set(CreateFeatureFlag::class, new CreateFeatureFlag(
            $repository,
            $this->createStub(TagRepositoryInterface::class),
            new FeatureAccessStrategyValidator($this->createStub(RuntimeStrategyRegistry::class)),
        ));
    }
}
