<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Presentation\Facade;

use Bitrix\Main\DI\ServiceLocator;
use Bitrix\Main\Result;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Sholokhov\Featureflag\Application\UseCase\DeleteFeatureFlag;
use Sholokhov\Featureflag\Domain\Entity\FeatureFlag;
use Sholokhov\Featureflag\Domain\Repository\FeatureFlagRepositoryInterface;
use Sholokhov\Featureflag\Presentation\Facade\Feature;

#[RunTestsInSeparateProcesses]
final class FeatureUnregisterTest extends TestCase
{
    protected function setUp(): void
    {
        require_once __DIR__ . '/../../../fixtures/BitrixFacadeStubs.php';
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
        ServiceLocator::getInstance()->set(DeleteFeatureFlag::class, new DeleteFeatureFlag($repository));

        $result = Feature::unregister('checkout.v2');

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
        ServiceLocator::getInstance()->set(DeleteFeatureFlag::class, new DeleteFeatureFlag($repository));

        $result = Feature::unregister('missing');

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
        ServiceLocator::getInstance()->set(DeleteFeatureFlag::class, new DeleteFeatureFlag($repository));

        $result = Feature::unregister('checkout.v2');

        self::assertFalse($result->isSuccess());
        self::assertSame(['Storage unavailable'], $result->getErrorMessages());
        self::assertArrayNotHasKey('feature', $result->getData());
    }
}
