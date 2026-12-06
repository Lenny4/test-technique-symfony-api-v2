<?php

namespace App\Entity;

use ApiPlatform\Doctrine\Orm\Filter\ExactFilter;
use ApiPlatform\Doctrine\Orm\Filter\SortFilter;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model as OpenApi;
use App\Doctrine\SubscriptionSearchFilter;
use App\Dto\SubscriptionInputDto;
use App\Enum\SubscriptionStatus;
use App\Exception\InvalidTransitionException;
use App\State\CreateSubscriptionProcessor;
use App\State\RejectSubscriptionProcessor;
use App\State\ValidateSubscriptionProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ApiResource(
    operations: [
        new GetCollection(parameters: [
            'status' => new QueryParameter(
                filter: new ExactFilter(),
                property: 'status',
                schema: ['type' => 'string', 'enum' => ['PENDING', 'VALIDATED', 'REJECTED']],
                description: 'Statut de la souscription.',
                castToArray: false,
            ),
            'product' => new QueryParameter(
                filter: new ExactFilter(),
                property: 'product',
                schema: ['type' => 'string'],
                description: 'Identifiant du produit (12) ou son IRI (/api/products/12).',
                castToArray: false,
                castToNativeType: true,
                castFn: [self::class, 'productIdFromQuery'],
                constraints: [new Assert\NotBlank(allowNull: true), new Assert\Regex('/^\d{1,9}$/', message: 'Identifiant de produit invalide.')],
            ),
            'order[createdAt]' => new QueryParameter(
                filter: new SortFilter(),
                property: 'createdAt',
                description: 'Tri par date de création.',
            ),
            'q' => new QueryParameter(
                filter: new SubscriptionSearchFilter(),
                schema: ['type' => 'string'],
                description: 'Recherche dans le nom et l\'email de l\'investisseur et le nom du produit, sans tenir compte des majuscules ni des accents.',
                castToArray: false,
            ),
        ]),
        new Post(input: SubscriptionInputDto::class, processor: CreateSubscriptionProcessor::class),
        new Get(),
        new Post(
            uriTemplate: '/subscriptions/{id}/validate',
            processor: ValidateSubscriptionProcessor::class,
            openapi: new OpenApi\Operation(summary: 'Valide une souscription en attente'),
            status: 200,
            input: false,
            read: true,
            deserialize: false,
            validate: false,
            throwOnNotFound: true,
            exceptionToStatus: [InvalidTransitionException::class => 409, OptimisticLockException::class => 409],
        ),
        new Post(
            uriTemplate: '/subscriptions/{id}/reject',
            processor: RejectSubscriptionProcessor::class,
            openapi: new OpenApi\Operation(summary: 'Rejette une souscription en attente'),
            status: 200,
            input: false,
            read: true,
            deserialize: false,
            validate: false,
            throwOnNotFound: true,
            exceptionToStatus: [InvalidTransitionException::class => 409, OptimisticLockException::class => 409],
        ),
    ],
    normalizationContext: ['groups' => ['subscription:read'], 'skip_null_values' => false],
    // L'id départage les souscriptions créées à la même seconde : la pagination reste stable.
    order: ['createdAt' => 'DESC', 'id' => 'DESC'],
)]
class Subscription
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['subscription:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['subscription:read'])]
    private Product $product;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['subscription:read'])]
    private Investor $investor;

    #[ORM\Column(type: Types::BIGINT)]
    #[Groups(['subscription:read'])]
    private int $amount;

    #[ORM\Column(length: 16, enumType: SubscriptionStatus::class)]
    #[Groups(['subscription:read'])]
    private SubscriptionStatus $status = SubscriptionStatus::Pending;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    #[Groups(['subscription:read'])]
    private \DateTimeImmutable $createdAt;

    /** Null tant que la souscription n'a pas changé de statut. */
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    #[Groups(['subscription:read'])]
    private ?\DateTimeImmutable $statusChangedAt = null;

    /** Verrou optimiste : une validation et un rejet simultanés ne peuvent pas aboutir tous les deux. */
    #[ORM\Version, ORM\Column(type: Types::INTEGER)]
    private int $version = 1;

    public function __construct(Product $product, Investor $investor, int $amount, \DateTimeImmutable $createdAt)
    {
        if ($amount <= 0 || !$product->acceptsAmount($amount)) {
            throw new \DomainException('Le montant doit être positif et au moins égal au minimum du produit.');
        }

        $this->product = $product;
        $this->investor = $investor;
        $this->amount = $amount;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getInvestor(): Investor
    {
        return $this->investor;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getStatus(): SubscriptionStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getStatusChangedAt(): ?\DateTimeImmutable
    {
        return $this->statusChangedAt;
    }

    /** @throws InvalidTransitionException */
    public function assertCanBecome(SubscriptionStatus $next): void
    {
        if (!$this->status->canBecome($next)) {
            throw new InvalidTransitionException($this->status, $next);
        }
    }

    /** @throws InvalidTransitionException */
    public function validate(\DateTimeImmutable $at): void
    {
        $this->changeStatus(SubscriptionStatus::Validated, $at);
        $this->product->collect($this->amount);
    }

    /** @throws InvalidTransitionException */
    public function reject(\DateTimeImmutable $at): void
    {
        $this->changeStatus(SubscriptionStatus::Rejected, $at);
    }

    /** Accepte « 12 » comme « /api/products/12 ». */
    public static function productIdFromQuery(mixed $value): mixed
    {
        return \is_string($value) ? preg_replace('#^/api/products/#', '', $value) : $value;
    }

    private function changeStatus(SubscriptionStatus $next, \DateTimeImmutable $at): void
    {
        $this->assertCanBecome($next);

        $this->status = $next;
        $this->statusChangedAt = $at;
    }
}
