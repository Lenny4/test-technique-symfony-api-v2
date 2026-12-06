<?php

namespace App\Tests\Api;

use App\Entity\Investor;
use App\Entity\Product;
use App\Entity\ProductType;
use App\Entity\Subscription;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

/**
 * Socle des tests d'API : base vidée et date figée avant chaque test.
 */
abstract class ApiTestCase extends WebTestCase
{
    use ClockSensitiveTrait;

    protected const NOW = '2026-06-15 10:00:00 UTC';

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        self::mockTime(new \DateTimeImmutable(self::NOW));
        $this->client = self::createClient();

        $connection = $this->em()->getConnection();
        self::assertSame('app_test', $connection->getDatabase(), 'Les tests vident la base : jamais ailleurs que sur app_test.');
        $connection->executeStatement('TRUNCATE subscription_history, subscription, product, investor RESTART IDENTITY CASCADE');
    }

    protected function em(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }

    /** Envoie une requête JSON et renvoie le corps décodé. */
    protected function api(string $method, string $uri, ?array $body = null): array
    {
        $contentType = 'PATCH' === $method ? 'application/merge-patch+json' : 'application/ld+json';
        $server = ['HTTP_ACCEPT' => 'application/ld+json'];
        if (null !== $body) {
            $server['CONTENT_TYPE'] = $contentType;
        }

        $this->client->request($method, $uri, server: $server, content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));

        return json_decode($this->client->getResponse()->getContent(), true) ?? [];
    }

    protected function createProduct(
        string $name = 'Pierre Rendement',
        ProductType $type = ProductType::AssuranceVie,
        int $minimumAmount = 100_000,
        int $collectionCap = 1_000_000_000,
    ): Product {
        $product = (new Product())->setName($name)->setType($type)->setMinimumAmount($minimumAmount)->setCollectionCap($collectionCap);
        $this->em()->persist($product);
        $this->em()->flush();

        return $product;
    }

    protected function createInvestor(string $name = 'Jean Martin', string $email = 'jean@example.com', string $birthDate = '1980-01-01'): Investor
    {
        $investor = (new Investor())->setName($name)->setEmail($email)->setBirthDate(new \DateTimeImmutable($birthDate));
        $this->em()->persist($investor);
        $this->em()->flush();

        return $investor;
    }

    protected function createSubscription(?Product $product = null, ?Investor $investor = null, int $amount = 150_000): Subscription
    {
        $subscription = new Subscription(
            $product ?? $this->createProduct(),
            $investor ?? $this->createInvestor(),
            $amount,
            Clock::get()->now(),
        );
        $this->em()->persist($subscription);
        $this->em()->flush();

        return $subscription;
    }

    /**
     * Messages publiés par la dernière requête : le transport in-memory est vidé à chaque requête.
     *
     * @return list<object>
     */
    protected function publishedMessages(): array
    {
        $transport = self::getContainer()->get('messenger.transport.async');

        return array_map(static fn ($envelope) => $envelope->getMessage(), array_values($transport->getSent()));
    }

    /** @return list<string> les champs en erreur de la réponse 422 */
    protected static function violationPaths(array $response): array
    {
        return array_column($response['violations'] ?? [], 'propertyPath');
    }
}
