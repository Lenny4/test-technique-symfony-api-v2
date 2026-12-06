<?php

namespace App\Kyc;

use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Réutilise pendant une heure la réponse KYC d'un investisseur, positive ou négative.
 * Une exception du prestataire n'est pas une réponse : elle n'est jamais mise en cache.
 */
#[AsAlias(KycCheckerInterface::class)]
#[AsDecorator(RemoteKycChecker::class, priority: 10)]
final readonly class CachedKycChecker implements KycCheckerInterface
{
    /** Durée acceptée par la Conformité. */
    private const int TTL_SECONDS = 3600;

    public function __construct(
        private KycCheckerInterface $inner,
        #[Autowire(service: 'cache.kyc')]
        private CacheInterface $cache,
    ) {
    }

    public function isUpToDate(string $investorEmail): bool
    {
        // Haché : « @ » est interdit dans une clé de cache, et l'email n'a pas à y apparaître.
        return $this->cache->get(
            hash('sha256', $investorEmail),
            function (ItemInterface $item) use ($investorEmail): bool {
                $item->expiresAfter(self::TTL_SECONDS);

                return $this->inner->isUpToDate($investorEmail);
            },
            // Pas de recalcul anticipé aléatoire : ici, chaque recalcul est facturé.
            beta: 0.0,
        );
    }
}
