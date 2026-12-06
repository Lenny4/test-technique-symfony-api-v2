<?php

namespace App\Service\Check\Eligibility;

use App\Dto\CheckFailureDto;
use App\Entity\Subscription;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Règle d'éligibilité propre à un type de produit. Chaque type a la sienne, désignée par #[AsTaggedItem].
 */
#[AutoconfigureTag]
interface EligibilityRule
{
    /** @return CheckFailureDto|null null si la souscription est éligible */
    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailureDto;
}
