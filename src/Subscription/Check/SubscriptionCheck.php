<?php

namespace App\Subscription\Check;

use App\Entity\Subscription;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Contrôle commun à toutes les souscriptions. Implémenter cette interface suffit à l'activer.
 */
#[AutoconfigureTag]
interface SubscriptionCheck
{
    /** @return CheckFailure|null null si le contrôle passe */
    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailure;
}
