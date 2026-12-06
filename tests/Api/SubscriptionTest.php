<?php

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;

final class SubscriptionTest extends ApiTestCase
{
    /** Une souscription naît PENDING et ne renvoie que l'essentiel de son produit et de son investisseur. */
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

    /** Le statut et les dates envoyés par le client sont ignorés. */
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

    /** Un montant invalide ou sous le minimum du produit donne un 422 sur le champ amount. */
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

    public static function invalidAmounts(): array
    {
        return [
            'un centime sous le minimum' => [99_999],
            'nul' => [0],
            'négatif' => [-100],
            'absent' => [null],
            'texte' => ['beaucoup'],
        ];
    }

    /** Un montant égal au minimum du produit est accepté. */
    public function testExactMinimumIsAccepted(): void
    {
        $this->api('POST', '/api/subscriptions', [
            'product' => '/api/products/'.$this->createProduct(minimumAmount: 100_000)->getId(),
            'investor' => '/api/investors/'.$this->createInvestor()->getId(),
            'amount' => 100_000,
        ]);

        self::assertResponseStatusCodeSame(201);
    }

    /** Une souscription vide donne un 422 qui liste tous les champs manquants. */
    public function testMissingFieldsAreAllListed(): void
    {
        $response = $this->api('POST', '/api/subscriptions', []);

        self::assertResponseStatusCodeSame(422);
        self::assertEqualsCanonicalizing(['product', 'investor', 'amount'], self::violationPaths($response));
    }

    /** Souscrire à un produit inexistant donne un 422 sur le champ product. */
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
