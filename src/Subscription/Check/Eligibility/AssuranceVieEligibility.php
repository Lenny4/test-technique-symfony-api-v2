<?php

namespace App\Subscription\Check\Eligibility;

use App\Entity\Subscription;
use App\Enum\ProductType;
use App\Subscription\Check\CheckFailure;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * « Aucun contrôle » est écrit noir sur blanc : un type sans règle est ainsi un oubli, jamais un choix implicite.
 */
#[AsTaggedItem(ProductType::AssuranceVie->value)]
final class AssuranceVieEligibility implements EligibilityRule
{
    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailure
    {
        return null;
    }
}
