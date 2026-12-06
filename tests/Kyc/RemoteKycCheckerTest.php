<?php

namespace App\Tests\Kyc;

use App\Kyc\RemoteKycChecker;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class RemoteKycCheckerTest extends TestCase
{
    public function testUpToDateForRegularEmail(): void
    {
        self::assertTrue((new RemoteKycChecker(new NullLogger(), 0))->isUpToDate('a@b.fr'));
    }

    public function testExpiredForKycExpireDomain(): void
    {
        self::assertFalse((new RemoteKycChecker(new NullLogger(), 0))->isUpToDate('x@kyc-expire.test'));
    }
}
