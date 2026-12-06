<?php

namespace App\Service\Check\Eligibility;

use App\Dto\CheckFailureDto;
use App\Entity\Subscription;
use App\Enum\ProductType;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(ProductType::Fcpi->value)]
final class FcpiEligibility implements EligibilityRule
{
    /** 100 € en centimes. */
    private const int STEP = 10_000;

    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailureDto
    {
        return 0 === $subscription->getAmount() % self::STEP
            ? null
            : new CheckFailureDto('eligibility_fcpi_multiple', 'Le montant d\'une souscription FCPI doit être un multiple de 100 €.');
    }
}
