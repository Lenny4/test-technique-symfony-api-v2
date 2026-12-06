<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Dto\SubscriptionInputDto;
use App\Entity\Subscription;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * @implements ProcessorInterface<SubscriptionInputDto, Subscription>
 */
final readonly class CreateSubscriptionProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ClockInterface $clock,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Subscription
    {
        $subscription = new Subscription($data->product, $data->investor, $data->amount, $this->clock->now());

        $this->entityManager->persist($subscription);
        $this->entityManager->flush();

        return $subscription;
    }
}
