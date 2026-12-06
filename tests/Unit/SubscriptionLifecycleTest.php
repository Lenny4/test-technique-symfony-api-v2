<?php

namespace App\Tests\Unit;

use App\Entity\Investor;
use App\Entity\Product;
use App\Entity\Subscription;
use App\Exception\ChecksFailedException;
use App\Service\Check\CheckFailure;
use App\Service\Check\SubscriptionCheck;
use App\Service\Check\SubscriptionChecks;
use App\Service\SubscriptionLifecycle;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Messenger\MessageBusInterface;

final class SubscriptionLifecycleTest extends TestCase
{
    public function testRefusedValidationIsLoggedWithItsCodes(): void
    {
        $check = $this->createStub(SubscriptionCheck::class);
        $check->method('check')->willReturn(new CheckFailure('max_amount', 'Montant trop élevé.'));

        $logger = $this->createMock(LoggerInterface::class);
        // Ni email ni nom : seulement l'id et les codes.
        $logger->expects(self::once())->method('info')->with(
            'Validation refusée',
            ['subscription_id' => null, 'codes' => ['max_amount']],
        );

        $lifecycle = new SubscriptionLifecycle(
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(MessageBusInterface::class),
            new MockClock(),
            new SubscriptionChecks([$check]),
            $logger,
        );

        $this->expectException(ChecksFailedException::class);
        $lifecycle->validate(new Subscription(
            (new Product())->setMinimumAmount(0),
            new Investor(),
            150_000,
            new \DateTimeImmutable(),
        ));
    }
}
