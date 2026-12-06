<?php

namespace App\Exception;

use App\Subscription\Check\CheckFailure;

final class ChecksFailedException extends \DomainException
{
    /** @param non-empty-list<CheckFailure> $failures */
    public function __construct(public readonly array $failures)
    {
        parent::__construct('La souscription ne passe pas les contrôles de validation.');
    }
}
