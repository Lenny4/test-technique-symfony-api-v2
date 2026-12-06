<?php

namespace App\Subscription\Check\Eligibility;

use App\Entity\Subscription;
use App\Subscription\Check\CheckFailure;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Règle d'éligibilité propre à un type de produit. Chaque type a la sienne, désignée par #[AsTaggedItem].
 */
#[AutoconfigureTag]
interface EligibilityRule
{
    /** @return CheckFailure|null null si la souscription est éligible */
    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailure;
}
