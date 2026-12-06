<?php

namespace App\Tests\Unit;

use App\Entity\SubscriptionStatus as Status;
use PHPUnit\Framework\TestCase;

final class SubscriptionStatusTest extends TestCase
{
    public function testOnlyPendingCanChange(): void
    {
        $allowed = [];
        foreach (Status::cases() as $from) {
            foreach (Status::cases() as $to) {
                if ($from->canBecome($to)) {
                    $allowed[] = "$from->value > $to->value";
                }
            }
        }

        self::assertSame(['PENDING > VALIDATED', 'PENDING > REJECTED'], $allowed);
    }
}
