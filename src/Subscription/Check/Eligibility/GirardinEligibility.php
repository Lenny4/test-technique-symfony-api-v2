<?php

namespace App\Subscription\Check\Eligibility;

use App\Entity\ProductType;
use App\Entity\Subscription;
use App\Subscription\Check\CheckFailure;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem(ProductType::Girardin->value)]
final class GirardinEligibility implements EligibilityRule
{
    private const string FIRST_DAY = '09-01';
    private const string LAST_DAY = '12-15';

    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailure
    {
        $day = $validationDate->format('m-d');

        return $day >= self::FIRST_DAY && $day <= self::LAST_DAY
            ? null
            : new CheckFailure('eligibility_girardin_period', 'Le Girardin industriel n\'est validable que du 1er septembre au 15 décembre.');
    }
}
