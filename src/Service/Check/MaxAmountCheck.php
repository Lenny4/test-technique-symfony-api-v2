<?php

namespace App\Service\Check;

use App\Dto\CheckFailureDto;
use App\Entity\Subscription;

final class MaxAmountCheck implements SubscriptionCheck
{
    /** 100 000 € en centimes. */
    private const int MAX_AMOUNT = 10_000_000;

    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailureDto
    {
        return $subscription->getAmount() <= self::MAX_AMOUNT
            ? null
            : new CheckFailureDto('max_amount', 'Le montant d\'une souscription ne peut pas dépasser 100 000 €.');
    }
}
