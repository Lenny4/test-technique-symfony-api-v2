<?php

namespace App\Subscription\Check;

use App\Entity\Subscription;
use App\Entity\SubscriptionStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Deux validations simultanées pour le même produit sont départagées par le verrou optimiste de Product.
 */
final readonly class DuplicateSubscriptionCheck implements SubscriptionCheck
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailure
    {
        $alreadyValidated = $this->entityManager->getRepository(Subscription::class)->count([
            'investor' => $subscription->getInvestor(),
            'product' => $subscription->getProduct(),
            'status' => SubscriptionStatus::Validated,
        ]);

        return 0 === $alreadyValidated
            ? null
            : new CheckFailure('duplicate_subscription', 'L\'investisseur a déjà une souscription validée sur ce produit.');
    }
}
