<?php

namespace App\Kyc;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

/**
 * Journalise la durée de chaque appel réel au prestataire, réussi ou non.
 * Placé sous le cache (priorité plus haute = plus près du service décoré) : une réponse en cache n'est pas mesurée.
 */
#[AsDecorator(KycCheckerInterface::class, priority: 20)]
final readonly class TimedKycChecker implements KycCheckerInterface
{
    public function __construct(
        private KycCheckerInterface $inner,
        private LoggerInterface $logger,
    ) {
    }

    public function isUpToDate(string $investorEmail): bool
    {
        $start = hrtime(true);

        try {
            return $this->inner->isUpToDate($investorEmail);
        } finally {
            $this->logger->info('Durée de l\'appel KYC : {duration_ms} ms', [
                'duration_ms' => intdiv(hrtime(true) - $start, 1_000_000),
            ]);
        }
    }
}
