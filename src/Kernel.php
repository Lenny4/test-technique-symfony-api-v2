<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function boot(): void
    {
        // Toute l'application est en UTC, quel que soit le réglage de PHP sur la machine.
        date_default_timezone_set('UTC');

        parent::boot();
    }
}
