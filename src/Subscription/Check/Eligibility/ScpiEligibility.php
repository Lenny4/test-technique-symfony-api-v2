<?php

namespace App\Subscription\Check\Eligibility;

use App\Entity\ProductType;
use App\Entity\Subscription;
use App\Subscription\Check\CheckFailure;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(ProductType::Scpi->value)]
final class ScpiEligibility implements EligibilityRule
{
    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailure
    {
        return $subscription->getInvestor()->isAdultOn($validationDate)
            ? null
            : new CheckFailure('eligibility_scpi_adult', 'L\'investisseur doit être majeur pour souscrire à une SCPI.');
    }
}
