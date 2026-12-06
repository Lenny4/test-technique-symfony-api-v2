<?php

namespace App\Message;

use App\Entity\SubscriptionStatus;

final readonly class SubscriptionStatusChanged
{
    public function __construct(
        public int $subscriptionId,
        public SubscriptionStatus $oldStatus,
        public SubscriptionStatus $newStatus,
        public \DateTimeImmutable $changedAt,
    ) {
    }
}
