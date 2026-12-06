<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model as OpenApi;
use App\Dto\SubscriptionInput;
use App\Exception\InvalidTransitionException;
use App\State\CreateSubscriptionProcessor;
use App\State\RejectSubscriptionProcessor;
use App\State\ValidateSubscriptionProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Post(input: SubscriptionInput::class, processor: CreateSubscriptionProcessor::class),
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

    private function changeStatus(SubscriptionStatus $next, \DateTimeImmutable $at): void
    {
        if (!$this->status->canBecome($next)) {
            throw new InvalidTransitionException($this->status, $next);
        }

        $this->status = $next;
        $this->statusChangedAt = $at;
    }
}
