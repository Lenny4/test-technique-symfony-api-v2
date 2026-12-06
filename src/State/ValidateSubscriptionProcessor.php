<?php

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Entity\Subscription;
use App\Exception\ChecksFailedException;
use App\Subscription\SubscriptionLifecycle;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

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
        try {
            $this->lifecycle->validate($data);
        } catch (ChecksFailedException $exception) {
            throw $this->toHttpError($exception);
        }

        return $data;
    }

    /** Même format de 422 que le reste de l'API : une liste « violations » avec code et message. */
    private function toHttpError(ChecksFailedException $exception): ValidationException
    {
        $violations = new ConstraintViolationList();
        foreach ($exception->failures as $failure) {
            $violations->add(new ConstraintViolation($failure->message, null, [], null, '', null, code: $failure->code));
        }

        return new ValidationException($violations, previous: $exception);
    }
}
