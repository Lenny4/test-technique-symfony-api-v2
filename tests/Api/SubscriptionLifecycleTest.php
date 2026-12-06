<?php

namespace App\Tests\Api;

use App\Entity\Subscription;
use App\Enum\SubscriptionStatus;
use App\Message\SubscriptionStatusChanged;
use Doctrine\ORM\OptimisticLockException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Clock\Clock;

final class SubscriptionLifecycleTest extends ApiTestCase
{
    /** Valider change le statut et sa date, augmente le total collecté et publie un message. */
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

    /** Rejeter change le statut et sa date et publie un message, sans toucher au total collecté. */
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

    /** Une souscription déjà traitée répond 409 : aucun message publié, total collecté inchangé. */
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

    public static function forbiddenTransitions(): array
    {
        return [
            'valider deux fois' => ['validate', 'validate'],
            'rejeter une validée' => ['validate', 'reject'],
            'valider une rejetée' => ['reject', 'validate'],
            'rejeter deux fois' => ['reject', 'reject'],
        ];
    }

    /** Valider ou rejeter une souscription inconnue répond 404. */
    #[DataProvider('transitions')]
    public function testUnknownSubscriptionIsNotFound(string $action): void
    {
        $this->api('POST', "/api/subscriptions/999/$action");

        self::assertResponseStatusCodeSame(404);
    }

    public static function transitions(): array
    {
        return [
            ['validate'],
            ['reject'],
        ];
    }

    /** Si une autre requête modifie le produit entre-temps, l'écriture est refusée au lieu d'écraser le total. */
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
