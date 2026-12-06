<?php

namespace App\Subscription\Check;

use App\Entity\Subscription;

final class CollectionCapCheck implements SubscriptionCheck
{
    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailure
    {
        return $subscription->getProduct()->canCollect($subscription->getAmount())
            ? null
            : new CheckFailure('collection_cap_exceeded', 'Le plafond de collecte du produit serait dépassé.');
    }
}
