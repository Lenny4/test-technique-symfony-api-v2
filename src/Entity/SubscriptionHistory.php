<?php

namespace App\Entity;

use App\Enum\SubscriptionStatus;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Journal des changements de statut, alimenté par le consommateur Messenger.
 * Pas de clé étrangère : l'historique survit à ce qu'il décrit.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_history_change', columns: ['subscription_id', 'new_status', 'changed_at'])]
class SubscriptionHistory
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column]
        public readonly int $subscriptionId,
        #[ORM\Column(length: 16, enumType: SubscriptionStatus::class)]
        public readonly SubscriptionStatus $oldStatus,
        #[ORM\Column(length: 16, enumType: SubscriptionStatus::class)]
        public readonly SubscriptionStatus $newStatus,
        #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
        public readonly \DateTimeImmutable $changedAt,
    ) {
    }
}
