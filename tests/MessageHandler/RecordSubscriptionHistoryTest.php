<?php

namespace App\Tests\MessageHandler;

use App\Entity\SubscriptionHistory;
use App\Entity\SubscriptionStatus;
use App\Message\SubscriptionStatusChanged;
use App\MessageHandler\RecordSubscriptionHistory;
use App\Tests\Api\ApiTestCase;

final class RecordSubscriptionHistoryTest extends ApiTestCase
{
    public function testEachMessageIsRecordedOnce(): void
    {
        $at = new \DateTimeImmutable(self::NOW);
        $message = new SubscriptionStatusChanged(12, SubscriptionStatus::Pending, SubscriptionStatus::Validated, $at);
        $handler = self::getContainer()->get(RecordSubscriptionHistory::class);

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
