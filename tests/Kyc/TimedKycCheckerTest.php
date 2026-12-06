<?php

namespace App\Tests\Kyc;

use App\Kyc\KycCheckerInterface;
use App\Kyc\TimedKycChecker;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

final class TimedKycCheckerTest extends TestCase
{
    /** La durée de chaque appel est journalisée, même s'il échoue. */
    public function testDurationIsLoggedEvenWhenTheCallFails(): void
    {
        $provider = $this->createStub(KycCheckerInterface::class);
        $provider->method('isUpToDate')->willReturnCallback(static function (string $email): bool {
            usleep(5_000);

            return 'panne@example.com' !== $email ?: throw new \RuntimeException();
        });
        $logger = new class extends AbstractLogger {
            /** @var list<int> */
            public array $durations = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->durations[] = $context['duration_ms'];
            }
        };
        $checker = new TimedKycChecker($provider, $logger);

        self::assertTrue($checker->isUpToDate('a@example.com'));
        try {
            $checker->isUpToDate('panne@example.com');
            self::fail('L\'erreur du prestataire doit remonter.');
        } catch (\RuntimeException) {
        }

        self::assertCount(2, $logger->durations);
        self::assertGreaterThanOrEqual(5, $logger->durations[0]);
    }
}
