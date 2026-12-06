<?php

namespace App\Tests\Api;

use App\Entity\Subscription;
use App\Entity\SubscriptionStatus;
use App\Message\SubscriptionStatusChanged;
use Doctrine\ORM\OptimisticLockException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Clock\Clock;

final class SubscriptionLifecycleTest extends ApiTestCase
{
    public function testValidate(): void
    {
        $subscription = $this->createSubscription(amount: 150_000);
        $response = $this->transition($subscription, 'validate');

        self::assertResponseStatusCodeSame(200);
        self::assertSame('VALIDATED', $response['status']);
        self::assertSame('2026-06-15T10:00:00+00:00', $response['statusChangedAt']);
        self::assertEquals([new SubscriptionStatusChanged(
            $subscription->getId(),
            SubscriptionStatus::Pending,
            SubscriptionStatus::Validated,
            new \DateTimeImmutable(self::NOW),
        )], $this->publishedMessages());
        self::assertSame(150_000, $this->totalCollected($subscription));
    }

    public function testReject(): void
    {
        $subscription = $this->createSubscription();
        $response = $this->transition($subscription, 'reject');

        self::assertResponseStatusCodeSame(200);
        self::assertSame('REJECTED', $response['status']);
        self::assertSame('2026-06-15T10:00:00+00:00', $response['statusChangedAt']);
        self::assertEquals([new SubscriptionStatusChanged(
            $subscription->getId(),
            SubscriptionStatus::Pending,
            SubscriptionStatus::Rejected,
            new \DateTimeImmutable(self::NOW),
        )], $this->publishedMessages());
        self::assertSame(0, $this->totalCollected($subscription));
    }

    #[DataProvider('forbiddenTransitions')]
    public function testForbiddenTransitionIsAConflict(string $first, string $second): void
    {
        $subscription = $this->createSubscription(amount: 150_000);
        $this->transition($subscription, $first);
        $this->transition($subscription, $second);

        self::assertResponseStatusCodeSame(409);
        self::assertSame([], $this->publishedMessages());
        self::assertSame('validate' === $first ? 150_000 : 0, $this->totalCollected($subscription));
    }

    public static function forbiddenTransitions(): iterable
    {
        yield 'valider deux fois' => ['validate', 'validate'];
        yield 'rejeter une validée' => ['validate', 'reject'];
        yield 'valider une rejetée' => ['reject', 'validate'];
        yield 'rejeter deux fois' => ['reject', 'reject'];
    }

    #[DataProvider('transitions')]
    public function testUnknownSubscriptionIsNotFound(string $action): void
    {
        $this->api('POST', "/api/subscriptions/999/$action");

        self::assertResponseStatusCodeSame(404);
    }

    public static function transitions(): iterable
    {
        yield ['validate'];
        yield ['reject'];
    }

    public function testConcurrentChangeOfTheSameProductIsDetected(): void
    {
        $subscription = $this->createSubscription();
        // Une autre requête modifie le produit entre notre lecture et notre écriture.
        $this->em()->getConnection()->executeStatement('UPDATE product SET total_collected = 42, version = version + 1');

        $subscription->validate(Clock::get()->now());

        $this->expectException(OptimisticLockException::class);
        $this->em()->flush();
    }

    private function transition(Subscription $subscription, string $action): array
    {
        return $this->api('POST', "/api/subscriptions/{$subscription->getId()}/$action");
    }

    private function totalCollected(Subscription $subscription): int
    {
        return $this->api('GET', '/api/products/'.$subscription->getProduct()->getId())['totalCollected'];
    }
}
