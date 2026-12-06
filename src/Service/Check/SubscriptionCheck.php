<?php

namespace App\Service\Check;

use App\Dto\CheckFailureDto;
use App\Entity\Subscription;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Contrôle commun à toutes les souscriptions. Implémenter cette interface suffit à l'activer.
 */
#[AutoconfigureTag]
interface SubscriptionCheck
{
    /** @return CheckFailureDto|null null si le contrôle passe */
    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailureDto;
}
