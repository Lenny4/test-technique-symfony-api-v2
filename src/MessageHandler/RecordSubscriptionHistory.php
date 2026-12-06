<?php

namespace App\MessageHandler;

use App\Entity\SubscriptionHistory;
use App\Message\SubscriptionStatusChanged;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class RecordSubscriptionHistory
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function __invoke(SubscriptionStatusChanged $message): void
    {
        // Messenger garantit « au moins une fois » : un message relivré ne doit pas créer de doublon.
        $alreadyRecorded = $this->entityManager->getRepository(SubscriptionHistory::class)->findOneBy([
            'subscriptionId' => $message->subscriptionId,
            'newStatus' => $message->newStatus,
            'changedAt' => $message->changedAt,
        ]);

        if (null !== $alreadyRecorded) {
            return;
        }

        $this->entityManager->persist(new SubscriptionHistory(
            $message->subscriptionId,
            $message->oldStatus,
            $message->newStatus,
            $message->changedAt,
        ));
        $this->entityManager->flush();
    }
}
