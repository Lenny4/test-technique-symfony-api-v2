<?php

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;

final class SubscriptionTest extends ApiTestCase
{
    public function testCreatedPendingWithoutUselessData(): void
    {
        $product = $this->createProduct();
        $investor = $this->createInvestor();

        $subscription = $this->api('POST', '/api/subscriptions', [
            'product' => '/api/products/'.$product->getId(),
            'investor' => '/api/investors/'.$investor->getId(),
            'amount' => 150_000,
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('PENDING', $subscription['status']);
        self::assertSame('2026-06-15T10:00:00+00:00', $subscription['createdAt']);
        self::assertNull($subscription['statusChangedAt']);
        self::assertSame(['@id', '@type', 'id', 'name', 'type'], array_keys($subscription['product']));
        self::assertSame(['@id', '@type', 'id', 'name', 'email'], array_keys($subscription['investor']));

        $this->api('GET', $subscription['@id']);
        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->api('GET', '/api/subscriptions')['totalItems']);
    }

    public function testClientChoosesNeitherStatusNorDates(): void
    {
        $subscription = $this->api('POST', '/api/subscriptions', [
            'product' => '/api/products/'.$this->createProduct()->getId(),
            'investor' => '/api/investors/'.$this->createInvestor()->getId(),
            'amount' => 150_000,
            'status' => 'VALIDATED',
            'createdAt' => '2000-01-01T00:00:00+00:00',
            'statusChangedAt' => '2000-01-01T00:00:00+00:00',
        ]);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('PENDING', $subscription['status']);
        self::assertSame('2026-06-15T10:00:00+00:00', $subscription['createdAt']);
        self::assertNull($subscription['statusChangedAt']);
    }

    #[DataProvider('invalidAmounts')]
    public function testInvalidAmountIsReportedOnAmount(mixed $amount): void
    {
        // Minimum à 0 hors cas « sous le minimum » : la règle « strictement positif » est bien testée seule.
        $response = $this->api('POST', '/api/subscriptions', [
            'product' => '/api/products/'.$this->createProduct(minimumAmount: 99_999 === $amount ? 100_000 : 0)->getId(),
            'investor' => '/api/investors/'.$this->createInvestor()->getId(),
            'amount' => $amount,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['amount'], self::violationPaths($response));
    }

    public static function invalidAmounts(): iterable
    {
        yield 'un centime sous le minimum' => [99_999];
        yield 'nul' => [0];
        yield 'négatif' => [-100];
        yield 'absent' => [null];
        yield 'texte' => ['beaucoup'];
    }

    public function testExactMinimumIsAccepted(): void
    {
        $this->api('POST', '/api/subscriptions', [
            'product' => '/api/products/'.$this->createProduct(minimumAmount: 100_000)->getId(),
            'investor' => '/api/investors/'.$this->createInvestor()->getId(),
            'amount' => 100_000,
        ]);

        self::assertResponseStatusCodeSame(201);
    }

    public function testMissingFieldsAreAllListed(): void
    {
        $response = $this->api('POST', '/api/subscriptions', []);

        self::assertResponseStatusCodeSame(422);
        self::assertEqualsCanonicalizing(['product', 'investor', 'amount'], self::violationPaths($response));
    }

    public function testUnknownProductIsRejected(): void
    {
        $response = $this->api('POST', '/api/subscriptions', [
            'product' => '/api/products/999',
            'investor' => '/api/investors/'.$this->createInvestor()->getId(),
            'amount' => 150_000,
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['product'], self::violationPaths($response));
    }
}
