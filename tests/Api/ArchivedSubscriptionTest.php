<?php

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;

final class ArchivedSubscriptionTest extends ApiTestCase
{
    private const REJECTED_AT = '2026-03-01 12:00:00 UTC';
    private const THIRTY_DAYS_LATER = '2026-03-31 12:00:00 UTC';
    private const ONE_SECOND_MORE = '2026-03-31 12:00:01 UTC';

    private string $uri;

    protected function setUp(): void
    {
        parent::setUp();

        // Créée bien avant : c'est la date du rejet qui compte, pas celle de création.
        self::mockTime(new \DateTimeImmutable('2025-01-01 UTC'));
        $this->uri = '/api/subscriptions/'.$this->createSubscription()->getId();
    }

    /** Rejetée il y a exactement 30 jours, une souscription est encore visible partout. */
    public function testStillVisibleAfterExactlyThirtyDays(): void
    {
        $this->rejectThenTravelTo(self::THIRTY_DAYS_LATER);

        self::assertSame(1, $this->api('GET', '/api/subscriptions')['totalItems']);
        $this->api('GET', $this->uri);
        self::assertResponseIsSuccessful();
        $this->api('POST', $this->uri.'/validate');
        self::assertResponseStatusCodeSame(409);
    }

    /** Une seconde plus tard, elle disparaît de la liste et du total, quels que soient les filtres. */
    #[DataProvider('filters')]
    public function testArchivedIsNeverListed(string $query): void
    {
        $this->rejectThenTravelTo(self::ONE_SECOND_MORE);

        $response = $this->api('GET', "/api/subscriptions?$query");

        self::assertSame(0, $response['totalItems']);
        self::assertSame([], $response['member']);
    }

    public static function filters(): array
    {
        return [
            'sans filtre' => [''],
            'statut REJECTED' => ['status=REJECTED'],
            'recherche' => ['q=jean'],
            'les deux' => ['status=REJECTED&q=jean'],
        ];
    }

    /** Toute requête qui vise une souscription archivée répond 404. */
    #[DataProvider('requests')]
    public function testArchivedIsNotFound(string $method, string $suffix): void
    {
        $this->rejectThenTravelTo(self::ONE_SECOND_MORE);

        $this->api($method, $this->uri.$suffix);

        self::assertResponseStatusCodeSame(404);
    }

    public static function requests(): array
    {
        return [
            'détail' => ['GET', ''],
            'validation' => ['POST', '/validate'],
            'rejet' => ['POST', '/reject'],
        ];
    }

    /** Une souscription validée n'est jamais archivée, même des années après. */
    public function testOldValidatedSubscriptionStaysVisible(): void
    {
        self::mockTime(new \DateTimeImmutable(self::REJECTED_AT));
        $this->api('POST', $this->uri.'/validate');
        self::mockTime(new \DateTimeImmutable('2030-01-01 UTC'));

        self::assertSame(1, $this->api('GET', '/api/subscriptions')['totalItems']);
    }

    private function rejectThenTravelTo(string $date): void
    {
        self::mockTime(new \DateTimeImmutable(self::REJECTED_AT));
        $this->api('POST', $this->uri.'/reject');
        self::assertResponseIsSuccessful();
        self::mockTime(new \DateTimeImmutable($date));
    }
}
