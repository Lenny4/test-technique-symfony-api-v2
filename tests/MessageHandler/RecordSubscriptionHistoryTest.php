<?php

namespace App\Tests\MessageHandler;

use App\Entity\SubscriptionHistory;
use App\Enum\SubscriptionStatus;
use App\Message\SubscriptionStatusChanged;
use App\MessageHandler\RecordSubscriptionHistory;
use App\Tests\Api\ApiTestCase;
use Psr\Log\LoggerInterface;

final class RecordSubscriptionHistoryTest extends ApiTestCase
{
    /** Un message est enregistré dans l'historique, et une seule fois s'il est relivré. */
    public function testEachMessageIsRecordedOnce(): void
    {
        $at = new \DateTimeImmutable(self::NOW);
        $message = new SubscriptionStatusChanged(12, SubscriptionStatus::Pending, SubscriptionStatus::Validated, $at);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');
        $handler = new RecordSubscriptionHistory($this->em(), $logger);

        $handler($message);
        $handler($message); // relivré par le transport

        $this->em()->clear();
        $history = $this->em()->getRepository(SubscriptionHistory::class)->findAll();
        self::assertCount(1, $history);
        self::assertSame(12, $history[0]->subscriptionId);
        self::assertSame(SubscriptionStatus::Pending, $history[0]->oldStatus);
        self::assertSame(SubscriptionStatus::Validated, $history[0]->newStatus);
        self::assertEquals($at, $history[0]->changedAt);
    }
}
