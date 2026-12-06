<?php

namespace App\Tests\Kyc;

use App\Kyc\CachedKycChecker;
use App\Kyc\KycCheckerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;

/**
 * Le prestataire est remplacé par un faux qui compte ses appels : rien n'est facturé.
 */
final class CachedKycCheckerTest extends TestCase
{
    private object $provider;
    private MockClock $clock;
    private CachedKycChecker $checker;

    protected function setUp(): void
    {
        $this->provider = new class implements KycCheckerInterface {
            /** @var list<string> */
            public array $calls = [];
            public bool $isDown = false;

            public function isUpToDate(string $investorEmail): bool
            {
                $this->calls[] = $investorEmail;
                if ($this->isDown) {
                    throw new \RuntimeException('Prestataire indisponible');
                }

                return !str_ends_with($investorEmail, '@kyc-expire.test');
            }
        };
        $this->clock = new MockClock();
        $this->checker = new CachedKycChecker($this->provider, new ArrayAdapter(clock: $this->clock));
    }

    /** 50 demandes pour le même investisseur ne font qu'un seul appel au prestataire. */
    public function testAnswerIsReusedForTheSameInvestor(): void
    {
        for ($i = 0; $i < 50; ++$i) {
            self::assertTrue($this->checker->isUpToDate('a@example.com'));
        }

        self::assertCount(1, $this->provider->calls);
    }

    /** Deux investisseurs ne partagent jamais la même réponse en cache. */
    public function testEachInvestorHasTheirOwnAnswer(): void
    {
        self::assertTrue($this->checker->isUpToDate('a@example.com'));
        self::assertFalse($this->checker->isUpToDate('a@kyc-expire.test'));

        self::assertSame(['a@example.com', 'a@kyc-expire.test'], $this->provider->calls);
    }

    /** Une réponse « non à jour » est aussi gardée en cache. */
    public function testNegativeAnswerIsReusedToo(): void
    {
        self::assertFalse($this->checker->isUpToDate('a@kyc-expire.test'));
        self::assertFalse($this->checker->isUpToDate('a@kyc-expire.test'));

        self::assertCount(1, $this->provider->calls);
    }

    /** La réponse est réutilisée pendant une heure, puis redemandée au prestataire. */
    public function testAnswerExpiresAfterOneHour(): void
    {
        $this->checker->isUpToDate('a@example.com');

        $this->clock->sleep(3590);
        $this->checker->isUpToDate('a@example.com');
        self::assertCount(1, $this->provider->calls);

        $this->clock->sleep(20);
        $this->checker->isUpToDate('a@example.com');
        self::assertCount(2, $this->provider->calls);
    }

    /** Une panne du prestataire n'est pas gardée en cache : l'appel suivant réessaie. */
    public function testFailureIsNotCached(): void
    {
        $this->provider->isDown = true;
        try {
            $this->checker->isUpToDate('a@example.com');
            self::fail('L\'erreur du prestataire doit remonter.');
        } catch (\RuntimeException) {
        }

        $this->provider->isDown = false;
        self::assertTrue($this->checker->isUpToDate('a@example.com'));
    }
}
