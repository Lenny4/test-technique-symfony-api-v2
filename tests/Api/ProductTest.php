<?php

namespace App\Tests\Api;

use PHPUnit\Framework\Attributes\DataProvider;

final class ProductTest extends ApiTestCase
{
    private const VALID = ['name' => 'Pierre', 'type' => 'SCPI', 'minimumAmount' => 100_000, 'collectionCap' => 5_000_000_000];

    /** Un produit créé se relit tel quel, même avec un très gros plafond, et son total collecté démarre à 0. */
    public function testCreateAndRead(): void
    {
        // 50 M€ de plafond : dépasse la capacité d'un INTEGER PostgreSQL.
        $created = $this->api('POST', '/api/products', self::VALID);
        self::assertResponseStatusCodeSame(201);

        $product = $this->api('GET', $created['@id']);
        self::assertResponseIsSuccessful();
        self::assertSame(5_000_000_000, $product['collectionCap']);
        self::assertSame(0, $product['totalCollected']);
    }

    /** Le client ne peut fixer le total collecté ni à la création ni à la modification. */
    public function testClientCannotSetTotalCollected(): void
    {
        $product = $this->api('POST', '/api/products', self::VALID + ['totalCollected' => 999]);
        self::assertSame(0, $product['totalCollected']);

        $product = $this->api('PATCH', $product['@id'], ['totalCollected' => 999, 'name' => 'Nouveau nom']);
        self::assertResponseIsSuccessful();
        self::assertSame(0, $product['totalCollected']);
        self::assertSame('Nouveau nom', $product['name']);
    }

    /** Chaque champ invalide donne un 422 qui désigne ce champ, et lui seul. */
    #[DataProvider('invalidFields')]
    public function testInvalidFieldIsReported(string $field, mixed $value): void
    {
        $response = $this->api('POST', '/api/products', [$field => $value] + self::VALID);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([$field], self::violationPaths($response));
    }

    public static function invalidFields(): array
    {
        return [
            'nom vide' => ['name', ''],
            'nom fait d\'espaces' => ['name', '   '],
            'type inconnu' => ['type', 'LIVRET_A'],
            'minimum négatif' => ['minimumAmount', -1],
            'montant décimal' => ['minimumAmount', 10.5],
            'plafond nul' => ['collectionCap', 0],
        ];
    }

    /** Un produit vide donne un 422 qui liste tous les champs manquants, pas seulement le premier. */
    public function testAllErrorsAreListed(): void
    {
        $response = $this->api('POST', '/api/products', []);

        self::assertResponseStatusCodeSame(422);
        self::assertEqualsCanonicalizing(['name', 'type', 'minimumAmount', 'collectionCap'], self::violationPaths($response));
    }

    /** Les règles s'appliquent aussi à la modification, pas seulement à la création. */
    public function testPatchIsValidatedToo(): void
    {
        $product = $this->createProduct();
        $response = $this->api('PATCH', '/api/products/'.$product->getId(), ['name' => '']);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(['name'], self::violationPaths($response));
    }

    /** La liste est découpée en pages de 30 et annonce le bon total. */
    public function testListIsPaginated(): void
    {
        for ($i = 1; $i <= 31; ++$i) {
            $this->createProduct("Produit $i");
        }

        $page1 = $this->api('GET', '/api/products');
        $page2 = $this->api('GET', '/api/products?page=2');

        self::assertSame(31, $page1['totalItems']);
        self::assertCount(30, $page1['member']);
        self::assertCount(1, $page2['member']);
    }
}
