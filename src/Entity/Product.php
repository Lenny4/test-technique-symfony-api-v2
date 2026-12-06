<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Enum\ProductType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Tous les montants sont en centimes. Colonnes BIGINT : un INTEGER plafonnerait à 21 M€.
 */
#[ORM\Entity]
#[ApiResource(
    operations: [new GetCollection(), new Post(), new Get(), new Patch()],
    normalizationContext: ['groups' => ['product:read'], 'skip_null_values' => false],
    denormalizationContext: ['groups' => ['product:write']],
    order: ['id' => 'ASC'],
)]
class Product
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['product:read', 'subscription:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    #[Groups(['product:read', 'product:write', 'subscription:read'])]
    private ?string $name = null;

    #[ORM\Column(length: 32, enumType: ProductType::class)]
    #[Assert\NotNull]
    #[Groups(['product:read', 'product:write', 'subscription:read'])]
    private ?ProductType $type = null;

    #[ORM\Column(type: Types::BIGINT)]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    #[Groups(['product:read', 'product:write'])]
    private ?int $minimumAmount = null;

    #[ORM\Column(type: Types::BIGINT)]
    #[Assert\NotNull]
    #[Assert\Positive]
    #[Groups(['product:read', 'product:write'])]
    private ?int $collectionCap = null;

    /** Pas de setter ni de groupe d'écriture : seul le domaine fait évoluer le total. */
    #[ORM\Column(type: Types::BIGINT)]
    #[Groups(['product:read'])]
    private int $totalCollected = 0;

    /** Verrou optimiste : deux validations simultanées ne peuvent pas s'écraser le total collecté. */
    #[ORM\Version, ORM\Column(type: Types::INTEGER)]
    private int $version = 1;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getType(): ?ProductType
    {
        return $this->type;
    }

    public function setType(?ProductType $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getMinimumAmount(): ?int
    {
        return $this->minimumAmount;
    }

    public function setMinimumAmount(?int $minimumAmount): self
    {
        $this->minimumAmount = $minimumAmount;

        return $this;
    }

    public function getCollectionCap(): ?int
    {
        return $this->collectionCap;
    }

    public function setCollectionCap(?int $collectionCap): self
    {
        $this->collectionCap = $collectionCap;

        return $this;
    }

    public function getTotalCollected(): int
    {
        return $this->totalCollected;
    }

    public function collect(int $amount): void
    {
        $this->totalCollected += $amount;
    }

    /** Atteindre exactement le plafond est permis. */
    public function canCollect(int $amount): bool
    {
        return $this->totalCollected + $amount <= $this->collectionCap;
    }

    public function acceptsAmount(int $amount): bool
    {
        return $amount >= $this->minimumAmount;
    }
}
