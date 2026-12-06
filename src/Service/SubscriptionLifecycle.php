<?php

namespace App\Service;

use App\Entity\Subscription;
use App\Enum\SubscriptionStatus;
use App\Exception\ChecksFailedException;
use App\Exception\InvalidTransitionException;
use App\Message\SubscriptionStatusChanged;
use App\Service\Check\SubscriptionChecks;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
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
        private LoggerInterface $logger,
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

        try {
            $this->checks->assertPass($subscription, $now);
        } catch (ChecksFailedException $exception) {
            $this->logger->info('Validation refusée', [
                'subscription_id' => $subscription->getId(),
                'codes' => array_column($exception->failures, 'code'),
            ]);

            throw $exception;
        }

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

        // Après la transaction : on ne journalise que ce qui est vraiment enregistré.
        $this->logger->info('Statut de souscription modifié', [
            'subscription_id' => $subscription->getId(),
            'old_status' => $oldStatus->value,
            'new_status' => $subscription->getStatus()->value,
        ]);
    }
}
