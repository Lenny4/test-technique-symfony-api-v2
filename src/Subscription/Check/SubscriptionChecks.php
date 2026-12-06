<?php

namespace App\Subscription\Check;

use App\Entity\Subscription;
use App\Exception\ChecksFailedException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Passe tous les contrôles, sans s'arrêter au premier échec.
 */
final readonly class SubscriptionChecks
{
    /** @param iterable<SubscriptionCheck> $checks */
    public function __construct(
        #[AutowireIterator(SubscriptionCheck::class)]
        private iterable $checks,
    ) {
    }

    /** @throws ChecksFailedException */
    public function assertPass(Subscription $subscription, \DateTimeImmutable $at): void
    {
        // Les règles métier parlent de jours (majorité, périodes) : ce sont ceux du calendrier français.
        $validationDate = $at->setTimezone(new \DateTimeZone('Europe/Paris'));

        $failures = [];
        foreach ($this->checks as $check) {
            if (null !== $failure = $check->check($subscription, $validationDate)) {
                $failures[] = $failure;
            }
        }

        if ([] !== $failures) {
            throw new ChecksFailedException($failures);
        }
    }
}
