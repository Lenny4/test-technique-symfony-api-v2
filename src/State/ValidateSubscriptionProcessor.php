<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Subscription;
use App\Subscription\SubscriptionLifecycle;

/**
 * @implements ProcessorInterface<Subscription, Subscription>
 */
final readonly class ValidateSubscriptionProcessor implements ProcessorInterface
{
    public function __construct(private SubscriptionLifecycle $lifecycle)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Subscription
    {
        $this->lifecycle->validate($data);

        return $data;
    }
}
