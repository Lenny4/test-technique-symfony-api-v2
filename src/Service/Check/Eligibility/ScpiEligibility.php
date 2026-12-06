<?php

namespace App\Service\Check\Eligibility;

use App\Dto\CheckFailureDto;
use App\Entity\Subscription;
use App\Enum\ProductType;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(ProductType::Scpi->value)]
final class ScpiEligibility implements EligibilityRule
{
    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailureDto
    {
        return $subscription->getInvestor()->isAdultOn($validationDate)
            ? null
            : new CheckFailureDto('eligibility_scpi_adult', 'L\'investisseur doit être majeur pour souscrire à une SCPI.');
    }
}
