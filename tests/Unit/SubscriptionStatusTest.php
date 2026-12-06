<?php

namespace App\Tests\Unit;

use App\Enum\SubscriptionStatus as Status;
use PHPUnit\Framework\TestCase;

final class SubscriptionStatusTest extends TestCase
{
    /** Seule une souscription PENDING peut changer de statut : vers VALIDATED ou REJECTED. */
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
