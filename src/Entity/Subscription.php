<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use App\Dto\SubscriptionInput;
use App\State\CreateSubscriptionProcessor;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity]
#[ApiResource(
    operations: [
        new GetCollection(),
        new Post(input: SubscriptionInput::class, processor: CreateSubscriptionProcessor::class),
        new Get(),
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
}
