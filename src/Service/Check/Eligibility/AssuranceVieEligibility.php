<?php

namespace App\Service\Check\Eligibility;

use App\Dto\CheckFailureDto;
use App\Entity\Subscription;
use App\Enum\ProductType;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * « Aucun contrôle » est écrit noir sur blanc : un type sans règle est ainsi un oubli, jamais un choix implicite.
 */
#[AsTaggedItem(ProductType::AssuranceVie->value)]
final class AssuranceVieEligibility implements EligibilityRule
{
    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailureDto
    {
        return null;
    }
}
