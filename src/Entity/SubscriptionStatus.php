<?php

namespace App\Entity;

enum SubscriptionStatus: string
{
    case Pending = 'PENDING';
    case Validated = 'VALIDATED';
    case Rejected = 'REJECTED';
}
