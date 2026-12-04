<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Presentation\Facade;

use Bitrix\Main\Result;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sholokhov\Featureflag\Application\Port\FeatureContextProviderInterface;
use Sholokhov\Featureflag\Application\Services\FeatureAccessStrategyValidator;
use Sholokhov\Featureflag\Application\UseCase\CreateFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag;
use Sholokhov\Featureflag\Application\UseCase\EvaluateFeatureFlag;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Repository\TagRepositoryInterface;
use Sholokhov\Featureflag\Domain\Rule\FeatureRuleRegistryInterface;
use Sholokhov\Featureflag\Domain\Strategy\StrategyRegistryInterface as RuntimeStrategyRegistry;
use Sholokhov\Featureflag\Infrastructure\DI\Factory\FeatureFactory;
use Sholokhov\Featureflag\Presentation\Facade\FeatureInterface;
use Sholokhov\Featureflag\Presentation\Port\FeatureServiceFactoryInterface;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\StrategyRegistryInterface as AdminStrategyRegistry;
use Sholokhov\Featureflag\Presentation\Facade\Feature;
use Sholokhov\Featureflag\Presentation\Input\FeatureFlagData;
use Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagFactory;
use Sholokhov\Featureflag\Presentation\Mapper\FeatureFlagInputMapper;
use Sholokhov\Featureflag\Presentation\Validation\StrategyConfigurationValidator;

final class FeatureTest extends TestCase
{
    public function testPublicFactoryReturnsFeatureContract(): void
    {
        $feature = FeatureFactory::get();
        self::assertInstanceOf(FeatureInterface::class, $feature);
        $result = $feature->register(new FeatureFlagData('checkout.v2', 'Checkout', false, strategies: [
            ['type' => 'unknown', 'config' => []],
        ]));

        self::assertFalse($result->isSuccess());
        self::assertSame(['Стратегия `unknown` не зарегистрирована'], $result->getErrorMessages());
    }

    public function testSuccessfulRegistrationReturnsThePersistedFeature(): void
    {
        $created = new FeatureFlag('checkout.v2', 'Saved name', 'Saved description', true, createdBy: 42);
        $repository = $this->createStub(FeatureFlagRepositoryInterface::class);
        $repository->method('create')->willReturn($created);
        $registration = $this->feature($repository);

        $result = $registration->register(new FeatureFlagData('checkout.v2', 'Original name', false));

        self::assertSame(Result::class, get_class($result));
        self::assertTrue($result->isSuccess());
        self::assertSame($created, $result->getData()['feature']);
        self::assertSame(42, $result->getData()['feature']->createdBy);
    }

    public function testInvalidStrategyReturnsValidationErrorsWithoutAFeature(): void
    {
        $repository = $this->createMock(FeatureFlagRepositoryInterface::class);
        $repository->expects(self::never())->method('create');
        $registration = $this->feature($repository);

        $result = $registration->register(new FeatureFlagData('checkout.v2', 'Checkout', false, strategies: [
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
        $registration = $this->feature($repository);

        $result = $registration->register(new FeatureFlagData('checkout.v2', 'Checkout', false));

        self::assertFalse($result->isSuccess());
        self::assertSame(['Storage unavailable'], $result->getErrorMessages());
        self::assertArrayNotHasKey('feature', $result->getData());
    }

    public function testSuccessfulUnregistrationReturnsTheDeletedFeature(): void
    {
        $feature = new FeatureFlag('checkout.v2', 'Checkout', 'Description', true, createdBy: 42);
        $stored = $feature;
        $repository = $this->createStub(FeatureFlagRepositoryInterface::class);
        $repository->method('findByCode')->willReturnCallback(static fn(string $code) => $stored);
        $repository->method('deleteByCode')->willReturnCallback(static function (string $code) use (&$stored): void {
            $stored = null;
        });
        $unregistration = $this->feature($repository);

        $result = $unregistration->unregister('checkout.v2');

        self::assertSame(Result::class, get_class($result));
        self::assertTrue($result->isSuccess());
        self::assertNull($stored);
        self::assertSame($feature, $result->getData()['feature']);
        self::assertSame(42, $result->getData()['feature']->createdBy);
    }

    public function testMissingFeatureReturnsAnError(): void
    {
        $repository = $this->createStub(FeatureFlagRepositoryInterface::class);
        $repository->method('findByCode')->willReturn(null);
        $unregistration = $this->feature($repository);

        $result = $unregistration->unregister('missing');

        self::assertFalse($result->isSuccess());
        self::assertSame(['Feature flag "missing" was not found'], $result->getErrorMessages());
        self::assertArrayNotHasKey('feature', $result->getData());
    }

    public function testPersistenceErrorReturnsNoDeletedFeature(): void
    {
        $feature = new FeatureFlag('checkout.v2', 'Checkout', '', true);
        $repository = $this->createStub(FeatureFlagRepositoryInterface::class);
        $repository->method('findByCode')->willReturn($feature);
        $repository->method('deleteByCode')->willThrowException(new RuntimeException('Storage unavailable'));
        $unregistration = $this->feature($repository);

        $result = $unregistration->unregister('checkout.v2');

        self::assertFalse($result->isSuccess());
        self::assertSame(['Storage unavailable'], $result->getErrorMessages());
        self::assertArrayNotHasKey('feature', $result->getData());
    }

    public function testFeatureChecksAndConditionalActions(): void
    {
        $repository = $this->createStub(FeatureFlagRepositoryInterface::class);
        $repository->method('findByCode')->willReturnCallback(static fn(string $code) =>
            $code === 'enabled' ? new FeatureFlag($code, 'Enabled', '', true) : null
        );
        $feature = $this->feature($repository);
        $selected = '';

        self::assertTrue($feature->isEnabled('enabled'));
        self::assertTrue($feature->isDisabled('missing'));
        self::assertTrue($feature->any(['missing', 'enabled']));
        self::assertFalse($feature->all(['enabled', 'missing']));
        self::assertFalse($feature->any([]));
        self::assertTrue($feature->all([]));
        $feature->when(
            'enabled',
            static function () use (&$selected): void { $selected = 'enabled'; },
            static function () use (&$selected): void { $selected = 'disabled'; },
        );
        self::assertSame('enabled', $selected);
        $feature->require('enabled');
        $this->expectException(RuntimeException::class);
        $feature->require('missing');
    }

    public function testEvaluationFailureIsTreatedAsDisabled(): void
    {
        $repository = $this->createStub(FeatureFlagRepositoryInterface::class);
        $repository->method('findByCode')->willThrowException(new RuntimeException('Storage unavailable'));

        self::assertFalse($this->feature($repository)->isEnabled('flag'));
    }

    public function testCheckingDoesNotResolveRegistrationOrDeletionServices(): void
    {
        $repository = $this->createStub(FeatureFlagRepositoryInterface::class);
        $repository->method('findByCode')->willReturn(null);
        $factory = $this->createMock(FeatureServiceFactoryInterface::class);
        $factory->expects(self::once())->method('getEvaluator')
            ->willReturn($this->serviceFactory($repository)->getEvaluator());
        $factory->expects(self::never())->method('getInputFactory');
        $factory->expects(self::never())->method('getCreator');
        $factory->expects(self::never())->method('getDeleter');

        self::assertFalse((new Feature($factory))->isEnabled('missing'));
    }

    public function testFactoryErrorsFollowThePublicErrorContract(): void
    {
        $factory = $this->createStub(FeatureServiceFactoryInterface::class);
        $factory->method('getEvaluator')->willThrowException(new RuntimeException('Evaluator unavailable'));
        $factory->method('getInputFactory')->willThrowException(new RuntimeException('Input factory unavailable'));
        $factory->method('getDeleter')->willThrowException(new RuntimeException('Deleter unavailable'));
        $feature = new Feature($factory);

        self::assertFalse($feature->isEnabled('flag'));
        $registered = $feature->register(new FeatureFlagData('flag', 'Flag', false));
        self::assertFalse($registered->isSuccess());
        self::assertSame(['Input factory unavailable'], $registered->getErrorMessages());
        $deleted = $feature->unregister('flag');
        self::assertFalse($deleted->isSuccess());
        self::assertSame(['Deleter unavailable'], $deleted->getErrorMessages());
    }

    private function feature(FeatureFlagRepositoryInterface $repository): FeatureInterface
    {
        return new Feature($this->serviceFactory($repository));
    }

    private function serviceFactory(FeatureFlagRepositoryInterface $repository): FeatureServiceFactoryInterface
    {
        $rules = $this->createStub(FeatureRuleRegistryInterface::class);
        $rules->method('forFeature')->willReturn([]);
        $runtimeStrategies = $this->createStub(RuntimeStrategyRegistry::class);
        $factory = $this->createStub(FeatureServiceFactoryInterface::class);
        $factory->method('getEvaluator')->willReturn(new EvaluateFeatureFlag(
            $repository,
            $rules,
            $runtimeStrategies,
            $this->createStub(FeatureContextProviderInterface::class),
        ));
        $factory->method('getInputFactory')->willReturn(new FeatureFlagFactory(
            new StrategyConfigurationValidator($this->createStub(AdminStrategyRegistry::class)),
            new FeatureFlagInputMapper(),
        ));
        $factory->method('getCreator')->willReturn(new CreateFeatureFlag(
            $repository,
            $this->createStub(TagRepositoryInterface::class),
            new FeatureAccessStrategyValidator($runtimeStrategies),
        ));
        $factory->method('getDeleter')->willReturn(new DeleteFeatureFlag($repository));

        return $factory;
    }
}
