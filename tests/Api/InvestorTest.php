<?php

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;

final class InvestorTest extends ApiTestCase
{
    private const VALID = ['name' => 'Hélène Durand', 'email' => 'helene@example.com', 'birthDate' => '1985-04-12'];

    /** Un investisseur peut être créé, modifié, relu et listé. */
    public function testCreateReadListAndUpdate(): void
    {
        $created = $this->api('POST', '/api/investors', self::VALID);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('1985-04-12', $created['birthDate']);

        $this->api('PATCH', $created['@id'], ['name' => 'Hélène Martin']);
        self::assertResponseIsSuccessful();

        self::assertSame('Hélène Martin', $this->api('GET', $created['@id'])['name']);
        self::assertSame(1, $this->api('GET', '/api/investors')['totalItems']);
    }

    /** Chaque champ invalide donne un 422 qui désigne ce champ, et lui seul. */
    #[DataProvider('invalidFields')]
    public function testInvalidFieldIsReported(string $field, mixed $value): void
    {
        $response = $this->api('POST', '/api/investors', [$field => $value] + self::VALID);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([$field], self::violationPaths($response));
    }

    public static function invalidFields(): array
    {
        return [
            'nom vide' => ['name', ''],
            'email invalide' => ['email', 'pas-un-email'],
            'date illisible' => ['birthDate', 'hier'],
            'naissance dans le futur' => ['birthDate', '2999-01-01'],
        ];
    }

    /** Un email déjà pris est refusé, même écrit avec d'autres majuscules. */
    #[DataProvider('duplicateEmails')]
    public function testEmailIsUnique(string $email): void
    {
        $this->createInvestor(email: 'helene@example.com');
        $response = $this->api('POST', '/api/investors', ['email' => $email] + self::VALID);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['email'], self::violationPaths($response));
    }

    public static function duplicateEmails(): array
    {
        return [
            'identique' => ['helene@example.com'],
            'casse différente' => ['Helene@Example.com'],
        ];
    }
}
