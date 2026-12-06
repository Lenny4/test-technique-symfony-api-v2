<?php

namespace App\Tests\Kyc;

use App\Kyc\CachedKycChecker;
use App\Kyc\KycCheckerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class KycWiringTest extends KernelTestCase
{
    /** Dans l'application, une demande de KYC passe d'abord par le cache. */
    public function testApplicationGoesThroughTheCache(): void
    {
        // Le cache doit être à l'extérieur : sinon on mesurerait aussi les réponses en cache.
        self::assertInstanceOf(CachedKycChecker::class, self::getContainer()->get(KycCheckerInterface::class));
    }
}
