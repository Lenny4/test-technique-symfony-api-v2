<?php

namespace App\Exception;

use App\Entity\SubscriptionStatus;

final class InvalidTransitionException extends \DomainException
{
    public function __construct(SubscriptionStatus $from, SubscriptionStatus $to)
    {
        parent::__construct(sprintf('Une souscription %s ne peut pas passer à %s.', $from->value, $to->value));
    }
}
