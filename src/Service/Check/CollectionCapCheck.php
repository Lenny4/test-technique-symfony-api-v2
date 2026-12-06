<?php

namespace App\Service\Check;

use App\Dto\CheckFailureDto;
use App\Entity\Subscription;

final class CollectionCapCheck implements SubscriptionCheck
{
    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailureDto
    {
        return $subscription->getProduct()->canCollect($subscription->getAmount())
            ? null
            : new CheckFailureDto('collection_cap_exceeded', 'Le plafond de collecte du produit serait dépassé.');
    }
}
