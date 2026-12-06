<?php

namespace App\Subscription;

use App\Entity\Subscription;
use App\Entity\SubscriptionStatus;
use App\Exception\ChecksFailedException;
use App\Exception\InvalidTransitionException;
use App\Message\SubscriptionStatusChanged;
use App\Subscription\Check\SubscriptionChecks;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Orchestre un changement de statut : le domaine décide, ce service enregistre et publie.
 */
final readonly class SubscriptionLifecycle
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private MessageBusInterface $bus,
        private ClockInterface $clock,
        private SubscriptionChecks $checks,
    ) {
    }

    /**
     * @throws InvalidTransitionException
     * @throws ChecksFailedException
     */
    public function validate(Subscription $subscription): void
    {
        $now = $this->clock->now();

        // D'abord le statut : une souscription déjà traitée est un conflit, inutile de payer un appel KYC.
        $subscription->assertCanBecome(SubscriptionStatus::Validated);
        $this->checks->assertPass($subscription, $now);

        $this->change($subscription, static fn () => $subscription->validate($now));
    }

    /** @throws InvalidTransitionException */
    public function reject(Subscription $subscription): void
    {
        $now = $this->clock->now();

        $this->change($subscription, static fn () => $subscription->reject($now));
    }

    private function change(Subscription $subscription, \Closure $transition): void
    {
        $oldStatus = $subscription->getStatus();
        $transition();

        // Avec le transport Doctrine, le message est inséré par la même connexion, donc dans la
        // même transaction : les deux aboutissent ou aucun. Ce n'est plus vrai avec RabbitMQ.
        $this->entityManager->wrapInTransaction(function () use ($subscription, $oldStatus): void {
            $this->entityManager->flush();

            $this->bus->dispatch(new SubscriptionStatusChanged(
                $subscription->getId(),
                $oldStatus,
                $subscription->getStatus(),
                $subscription->getStatusChangedAt(),
            ));
        });
    }
}
