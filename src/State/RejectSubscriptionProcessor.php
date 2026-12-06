<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Entity\Subscription;
use App\Subscription\SubscriptionLifecycle;

/**
 * @implements ProcessorInterface<Subscription, Subscription>
 */
final readonly class RejectSubscriptionProcessor implements ProcessorInterface
{
    public function __construct(private SubscriptionLifecycle $lifecycle)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Subscription
    {
        $this->lifecycle->reject($data);

        return $data;
    }
}
