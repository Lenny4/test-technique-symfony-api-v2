<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_investor_email', columns: ['email'])]
#[UniqueEntity('email')]
#[ApiResource(
    operations: [new GetCollection(), new Post(), new Get(), new Patch()],
    normalizationContext: ['groups' => ['investor:read'], 'skip_null_values' => false],
    denormalizationContext: ['groups' => ['investor:write']],
    order: ['id' => 'ASC'],
)]
class Investor
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    #[Groups(['investor:read', 'subscription:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(normalizer: 'trim')]
    #[Assert\Length(max: 255)]
    #[Groups(['investor:read', 'investor:write', 'subscription:read'])]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 255)]
    #[Groups(['investor:read', 'investor:write', 'subscription:read'])]
    private ?string $email = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull]
    #[Assert\LessThanOrEqual('today')]
    #[Context(
        normalizationContext: [DateTimeNormalizer::FORMAT_KEY => 'Y-m-d'],
        denormalizationContext: [DateTimeNormalizer::FORMAT_KEY => '!Y-m-d'],
    )]
    #[Groups(['investor:read', 'investor:write'])]
    private ?\DateTimeImmutable $birthDate = null;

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

    public function getEmail(): ?string
    {
        return $this->email;
    }

    /** Mis en minuscules : sans cela « A@x.fr » et « a@x.fr » passeraient pour deux investisseurs. */
    public function setEmail(?string $email): self
    {
        $this->email = null === $email ? null : mb_strtolower($email);

        return $this;
    }

    public function getBirthDate(): ?\DateTimeImmutable
    {
        return $this->birthDate;
    }

    public function setBirthDate(?\DateTimeImmutable $birthDate): self
    {
        $this->birthDate = $birthDate;

        return $this;
    }

    /** Majeur dès le jour de ses 18 ans. */
    public function isAdultOn(\DateTimeImmutable $date): bool
    {
        return $this->birthDate->modify('+18 years')->format('Y-m-d') <= $date->format('Y-m-d');
    }
}
