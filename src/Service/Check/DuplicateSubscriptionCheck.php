<?php

namespace App\Service\Check;

use App\Dto\CheckFailureDto;
use App\Entity\Subscription;
use App\Enum\SubscriptionStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Deux validations simultanées pour le même produit sont départagées par le verrou optimiste de Product.
 */
final readonly class DuplicateSubscriptionCheck implements SubscriptionCheck
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailureDto
    {
        $alreadyValidated = $this->entityManager->getRepository(Subscription::class)->count([
            'investor' => $subscription->getInvestor(),
            'product' => $subscription->getProduct(),
            'status' => SubscriptionStatus::Validated,
        ]);

        return 0 === $alreadyValidated
            ? null
            : new CheckFailureDto('duplicate_subscription', 'L\'investisseur a déjà une souscription validée sur ce produit.');
    }
}
