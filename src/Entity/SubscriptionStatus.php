<?php

namespace App\Entity;

enum SubscriptionStatus: string
{
    case Pending = 'PENDING';
    case Validated = 'VALIDATED';
    case Rejected = 'REJECTED';

    public function canBecome(self $next): bool
    {
        return match ($this) {
            self::Pending => self::Validated === $next || self::Rejected === $next,
            self::Validated, self::Rejected => false,
        };
    }
}
