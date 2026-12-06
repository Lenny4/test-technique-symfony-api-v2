<?php

namespace App\Dto;

use App\Entity\Investor;
use App\Entity\Product;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Ce que le client a le droit d'envoyer pour souscrire : ni statut, ni dates.
 */
final class SubscriptionInputDto
{
    #[Assert\NotNull]
    public ?Product $product = null;

    #[Assert\NotNull]
    public ?Investor $investor = null;

    #[Assert\NotNull]
    #[Assert\Positive]
    public ?int $amount = null;

    #[Assert\Callback]
    public function validateMinimumAmount(ExecutionContextInterface $context): void
    {
        // Montant absent ou non positif : déjà signalé par les contraintes ci-dessus.
        if (null === $this->product || null === $this->amount || $this->amount <= 0) {
            return;
        }

        if (!$this->product->acceptsAmount($this->amount)) {
            $context->buildViolation('Le montant doit être au moins égal au minimum du produit ({{ minimum }} centimes).')
                ->setParameter('{{ minimum }}', (string) $this->product->getMinimumAmount())
                ->atPath('amount')
                ->addViolation();
        }
    }
}
