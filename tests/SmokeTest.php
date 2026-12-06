<?php

namespace App\Tests;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Vérifie que le squelette démarre.
 */
final class SmokeTest extends WebTestCase
{
    public function testApiDocumentationIsServed(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api', server: ['HTTP_ACCEPT' => 'application/ld+json']);

        self::assertResponseIsSuccessful();
    }

    public function testHomePageLeadsToCandidatePage(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');

        self::assertResponseRedirects('/candidat.html');
    }
}
