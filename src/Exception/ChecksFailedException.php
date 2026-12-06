<?php

namespace App\Exception;

use App\Dto\CheckFailureDto;

final class ChecksFailedException extends \DomainException
{
    /** @param non-empty-list<CheckFailureDto> $failures */
    public function __construct(public readonly array $failures)
    {
        parent::__construct('La souscription ne passe pas les contrôles de validation.');
    }
}
