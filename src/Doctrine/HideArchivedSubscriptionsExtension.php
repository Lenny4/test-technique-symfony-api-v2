<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Subscription;
use App\Entity\SubscriptionStatus;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Psr\Clock\ClockInterface;

/**
 * Une souscription rejetée depuis plus de 30 jours est archivée : elle disparaît de toute l'API.
 * Placée ici, la règle s'applique à chaque requête d'API Platform (liste, total, détail, transitions).
 */
final readonly class HideArchivedSubscriptionsExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface
{
    private const string ARCHIVE_AFTER = '30 days';

    public function __construct(private ClockInterface $clock)
    {
    }

    public function applyToCollection(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $this->hideArchived($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    public function applyToItem(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, array $identifiers, ?Operation $operation = null, array $context = []): void
    {
        $this->hideArchived($queryBuilder, $queryNameGenerator, $resourceClass);
    }

    private function hideArchived(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass): void
    {
        if (Subscription::class !== $resourceClass) {
            return;
        }

        $root = $queryBuilder->getRootAliases()[0];
        $rejected = $queryNameGenerator->generateParameterName('rejected');
        $threshold = $queryNameGenerator->generateParameterName('threshold');

        // En UTC, 30 jours font toujours 30 × 24 h, changement d'heure ou non.
        $thirtyDaysAgo = $this->clock->now()->setTimezone(new \DateTimeZone('UTC'))->modify('-'.self::ARCHIVE_AFTER);

        $expr = $queryBuilder->expr();

        // Inégalité stricte : rejetée il y a exactement 30 jours, elle est encore visible.
        $queryBuilder
            ->andWhere($expr->not($expr->andX(
                $expr->eq("$root.status", ":$rejected"),
                $expr->lt("$root.statusChangedAt", ":$threshold"),
            )))
            ->setParameter($rejected, SubscriptionStatus::Rejected)
            ->setParameter($threshold, $thirtyDaysAgo, Types::DATETIMETZ_IMMUTABLE);
    }
}
