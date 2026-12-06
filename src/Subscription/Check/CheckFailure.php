<?php

namespace App\Subscription\Check;

/**
 * Un contrôle en échec. Le code est stable (les clients peuvent s'appuyer dessus), le message peut changer.
 */
final readonly class CheckFailure
{
    public function __construct(
        public string $code,
        public string $message,
    ) {
    }
}
