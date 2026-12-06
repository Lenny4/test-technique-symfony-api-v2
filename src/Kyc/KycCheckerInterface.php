<?php

namespace App\Kyc;

interface KycCheckerInterface
{
    /** Indique si le dossier KYC de l'investisseur est à jour. */
    public function isUpToDate(string $investorEmail): bool;
}
