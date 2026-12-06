<?php

namespace App\Service\Check;

use App\Dto\CheckFailureDto;
use App\Entity\Subscription;
use App\Kyc\KycCheckerInterface;

final readonly class KycCheck implements SubscriptionCheck
{
    public function __construct(private KycCheckerInterface $kycChecker)
    {
    }

    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailureDto
    {
        return $this->kycChecker->isUpToDate($subscription->getInvestor()->getEmail())
            ? null
            : new CheckFailureDto('kyc_outdated', 'Le dossier KYC de l\'investisseur n\'est pas à jour.');
    }
}
