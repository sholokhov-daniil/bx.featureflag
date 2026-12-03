<?php

declare(strict_types=1);

namespace Sholokhov\Featureflag\Tests\Unit\Presentation\Admin\Strategy;

use PHPUnit\Framework\TestCase;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn\IpListStrategy;
use Sholokhov\Featureflag\Presentation\Admin\Strategy\BuiltIn\IpRangeStrategy;

final class IpStrategiesTest extends TestCase
{
    public function testIpRangeFieldsNormalizeAndValidateConfiguration(): void
    {
        $strategy = new IpRangeStrategy();

        self::assertSame(
            ['from' => '192.0.2.10', 'to' => '192.0.2.20'],
            $strategy->normalizeConfig(['from' => ' 192.0.2.10 ', 'to' => ' 192.0.2.20 ']),
        );
    }

    public function testIpListFieldsNormalizeConfiguration(): void
    {
        $strategy = new IpListStrategy();

        self::assertSame(
            ['ips' => ['192.0.2.10', '192.0.2.20']],
            $strategy->normalizeConfig(['ips' => '192.0.2.10, 192.0.2.20']),
        );
    }
}
