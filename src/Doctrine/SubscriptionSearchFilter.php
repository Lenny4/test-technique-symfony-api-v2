<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Filter\FilterInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\Operation;
use Doctrine\ORM\QueryBuilder;

/**
 * ?q= : cherche dans le nom et l'email de l'investisseur et dans le nom du produit,
 * sans tenir compte des majuscules ni des accents.
 */
final class SubscriptionSearchFilter implements FilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    public function apply(QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, ?Operation $operation = null, array $context = []): void
    {
        $search = $context['parameter']->getValue();
        if (!\is_string($search) || '' === $search = trim($search)) {
            return;
        }

        $root = $queryBuilder->getRootAliases()[0];
        $investor = $queryNameGenerator->generateJoinAlias('investor');
        $product = $queryNameGenerator->generateJoinAlias('product');
        $parameter = $queryNameGenerator->generateParameterName('q');

        $matches = array_map(
            static fn (string $field) => "LOWER(UNACCENT($field)) LIKE LOWER(UNACCENT(:$parameter))",
            ["$investor.name", "$investor.email", "$product.name"],
        );

        // Un seul andWhere contenant les OR : la recherche ne court-circuite pas les autres filtres.
        $queryBuilder
            ->join("$root.investor", $investor)
            ->join("$root.product", $product)
            ->andWhere($queryBuilder->expr()->orX(...$matches))
            // « % » et « _ » saisis par l'utilisateur sont cherchés tels quels.
            ->setParameter($parameter, '%'.addcslashes($search, '\\%_').'%');
    }
}
