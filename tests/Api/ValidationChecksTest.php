<?php

namespace App\Tests\Api;

use App\Entity\Subscription;
use App\Enum\ProductType;
use PHPUnit\Framework\Attributes\DataProvider;

final class ValidationChecksTest extends ApiTestCase
{
    public function testOutdatedKyc(): void
    {
        $investor = $this->createInvestor(email: 'jean@kyc-expire.test');

        self::assertSame(['kyc_outdated'], $this->validate($this->createSubscription(investor: $investor)));
    }

    #[DataProvider('caps')]
    public function testCollectionCap(int $cap, array $expected): void
    {
        $product = $this->createProduct(collectionCap: $cap);
        $first = $this->createSubscription($product, $this->createInvestor(), 200_000);
        $second = $this->createSubscription($product, $this->createInvestor(email: 'autre@example.com'), 150_000);

        self::assertSame([], $this->validate($first));
        self::assertSame($expected, $this->validate($second));
    }

    public static function caps(): iterable
    {
        yield 'atteint exactement' => [350_000, []];
        yield 'dépassé d\'un centime' => [349_999, ['collection_cap_exceeded']];
    }

    #[DataProvider('birthDates')]
    public function testScpiRequiresAnAdult(string $now, string $birthDate, array $expected): void
    {
        self::mockTime(new \DateTimeImmutable($now));
        $subscription = $this->createSubscription(
            $this->createProduct(type: ProductType::Scpi),
            $this->createInvestor(birthDate: $birthDate),
        );

        self::assertSame($expected, $this->validate($subscription));
    }

    public static function birthDates(): iterable
    {
        yield '18 ans aujourd\'hui' => ['2026-06-15 10:00 UTC', '2008-06-15', []];
        yield '18 ans demain' => ['2026-06-15 10:00 UTC', '2008-06-16', ['eligibility_scpi_adult']];
        yield '18 ans à Paris, mais pas encore en UTC' => ['2026-06-16 00:30 Europe/Paris', '2008-06-16', ['eligibility_scpi_adult']];
    }

    #[DataProvider('fcpiAmounts')]
    public function testFcpiAmountIsAMultipleOfAHundredEuros(int $amount, array $expected): void
    {
        $subscription = $this->createSubscription($this->createProduct(type: ProductType::Fcpi), amount: $amount);

        self::assertSame($expected, $this->validate($subscription));
    }

    public static function fcpiAmounts(): iterable
    {
        yield '1 500 €' => [150_000, []];
        yield '1 550 €' => [155_000, ['eligibility_fcpi_multiple']];
        yield '1 500,01 €' => [150_001, ['eligibility_fcpi_multiple']];
    }

    public function testRulesOfOtherTypesDoNotApply(): void
    {
        $subscription = $this->createSubscription(
            $this->createProduct(type: ProductType::AssuranceVie),
            $this->createInvestor(birthDate: '2020-01-01'),
            150_001,
        );

        self::assertSame([], $this->validate($subscription));
    }

    #[DataProvider('productTypes')]
    public function testEveryProductTypeHasAnEligibilityRule(ProductType $type): void
    {
        // Sans règle pour ce type, la validation échouerait en 500.
        $this->validate($this->createSubscription($this->createProduct(type: $type)));

        self::assertContains($this->client->getResponse()->getStatusCode(), [200, 422]);
    }

    public static function productTypes(): iterable
    {
        foreach (ProductType::cases() as $type) {
            yield $type->value => [$type];
        }
    }

    public function testEveryFailureIsListedAndNothingChanges(): void
    {
        $subscription = $this->createDoomedSubscription();

        self::assertSame(
            ['collection_cap_exceeded', 'eligibility_fcpi_multiple', 'kyc_outdated'],
            $this->validate($subscription),
        );
        self::assertSame([], $this->publishedMessages());

        $after = $this->api('GET', '/api/subscriptions/'.$subscription->getId());
        self::assertSame('PENDING', $after['status']);
        self::assertNull($after['statusChangedAt']);
        self::assertSame(0, $this->api('GET', '/api/products/'.$subscription->getProduct()->getId())['totalCollected']);
    }

    public function testConflictPrevailsOverChecks(): void
    {
        $subscription = $this->createDoomedSubscription();
        $this->api('POST', "/api/subscriptions/{$subscription->getId()}/reject");
        self::assertResponseIsSuccessful();

        $this->api('POST', "/api/subscriptions/{$subscription->getId()}/validate");

        self::assertResponseStatusCodeSame(409);
    }

    #[DataProvider('maxAmounts')]
    public function testMaxAmount(int $amount, array $expected): void
    {
        self::assertSame($expected, $this->validate($this->createSubscription(amount: $amount)));
    }

    public static function maxAmounts(): iterable
    {
        yield '100 000 € exactement' => [10_000_000, []];
        yield 'un centime de plus' => [10_000_001, ['max_amount']];
    }

    public function testSecondValidatedSubscriptionOnTheSameProductIsRefused(): void
    {
        $product = $this->createProduct();
        $investor = $this->createInvestor();
        $first = $this->createSubscription($product, $investor);
        $second = $this->createSubscription($product, $investor);

        self::assertSame([], $this->validate($first));
        self::assertSame(['duplicate_subscription'], $this->validate($second));
    }

    public function testOnlyValidatedSubscriptionsOfTheSamePairCountAsDuplicates(): void
    {
        $product = $this->createProduct();
        $investor = $this->createInvestor();
        $rejected = $this->createSubscription($product, $investor);
        $this->createSubscription($product, $investor); // reste en attente
        $otherProduct = $this->createSubscription($this->createProduct('Autre'), $investor);
        $otherInvestor = $this->createSubscription($product, $this->createInvestor(email: 'autre@example.com'));
        $subscription = $this->createSubscription($product, $investor);

        $this->api('POST', "/api/subscriptions/{$rejected->getId()}/reject");

        self::assertSame([], $this->validate($otherProduct));
        self::assertSame([], $this->validate($otherInvestor));
        self::assertSame([], $this->validate($subscription));
    }

    #[DataProvider('girardinDates')]
    public function testGirardinPeriod(string $now, array $expected): void
    {
        self::mockTime(new \DateTimeImmutable($now));
        $subscription = $this->createSubscription($this->createProduct(type: ProductType::Girardin));

        self::assertSame($expected, $this->validate($subscription));
    }

    public static function girardinDates(): iterable
    {
        $closed = ['eligibility_girardin_period'];

        // En UTC : à l'extérieur puis à l'intérieur de chaque borne, à une seconde près.
        yield '31 août 23:59:59' => ['2026-08-31 23:59:59 UTC', $closed];
        yield '1er septembre 00:00:00' => ['2026-09-01 00:00:00 UTC', []];
        yield '15 décembre 23:59:59' => ['2026-12-15 23:59:59 UTC', []];
        yield '16 décembre 00:00:00' => ['2026-12-16 00:00:00 UTC', $closed];
        yield '1er septembre à Paris, encore le 31 août en UTC' => ['2026-09-01 00:00:00 Europe/Paris', $closed];
        yield 'autre année' => ['2031-10-10 12:00:00 UTC', []];
        yield 'janvier' => ['2027-01-10 12:00:00 UTC', $closed];
    }

    public function testOldAndNewChecksAreListedTogether(): void
    {
        $product = $this->createProduct(type: ProductType::Girardin, collectionCap: 1_000_000);
        $investor = $this->createInvestor();
        $first = $this->createSubscription($product, $investor);
        $second = $this->createSubscription($product, $investor, 10_000_001);

        self::mockTime(new \DateTimeImmutable('2026-10-01 UTC'));
        self::assertSame([], $this->validate($first));

        self::mockTime(new \DateTimeImmutable('2027-01-01 UTC'));
        $this->api('PATCH', '/api/investors/'.$investor->getId(), ['email' => 'jean@kyc-expire.test']);
        self::assertSame(
            ['collection_cap_exceeded', 'duplicate_subscription', 'eligibility_girardin_period', 'kyc_outdated', 'max_amount'],
            $this->validate($second),
        );
    }

    private function createDoomedSubscription(): Subscription
    {
        return $this->createSubscription(
            $this->createProduct(type: ProductType::Fcpi, collectionCap: 120_000),
            $this->createInvestor(email: 'jean@kyc-expire.test'),
            150_001,
        );
    }

    /** @return list<string> les codes des contrôles en échec, triés ; vide si la validation a réussi */
    private function validate(Subscription $subscription): array
    {
        $response = $this->api('POST', "/api/subscriptions/{$subscription->getId()}/validate");
        $codes = array_column($response['violations'] ?? [], 'code');
        sort($codes);

        self::assertResponseStatusCodeSame([] === $codes ? 200 : 422);
        foreach ($response['violations'] ?? [] as $violation) {
            self::assertNotEmpty($violation['message']);
        }

        return $codes;
    }
}
