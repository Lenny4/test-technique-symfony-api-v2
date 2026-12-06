<?php

namespace App\Kyc;

use Psr\Log\LoggerInterface;

/**
 * Fourni par l'équipe Conformité. Ne pas modifier ce fichier.
 */
final class RemoteKycChecker implements KycCheckerInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly int $latencyMs,
    ) {
    }

    public function isUpToDate(string $investorEmail): bool
    {
        usleep($this->latencyMs * 1000);
        $this->logger->info('Appel KYC facturé', ['email' => $investorEmail]);

        return !str_ends_with($investorEmail, '@kyc-expire.test');
    }
}
