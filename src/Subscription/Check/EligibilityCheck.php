<?php

namespace App\Subscription\Check;

use App\Entity\Subscription;
use App\Subscription\Check\Eligibility\EligibilityRule;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

/**
 * Toute souscription passe un contrôle d'éligibilité ; le type du produit décide lequel.
 */
final readonly class EligibilityCheck implements SubscriptionCheck
{
    public function __construct(
        #[AutowireLocator(EligibilityRule::class)]
        private ContainerInterface $rules,
    ) {
    }

    public function check(Subscription $subscription, \DateTimeImmutable $validationDate): ?CheckFailure
    {
        // Type sans règle : le locator lève une exception. Mieux vaut une erreur qu'une validation non contrôlée.
        return $this->rules->get($subscription->getProduct()->getType()->value)->check($subscription, $validationDate);
    }
}
