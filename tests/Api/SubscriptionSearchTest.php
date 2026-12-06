<?php

namespace App\Tests\Api;

use App\Entity\Product;
use PHPUnit\Framework\Attributes\DataProvider;

final class SubscriptionSearchTest extends ApiTestCase
{
    /** @var array<string, int> */
    private array $ids;
    private int $epargneId;

    protected function setUp(): void
    {
        parent::setUp();

        $epargne = $this->createProduct('Épargne Sérénité');
        $pierre = $this->createProduct('Pierre 100%');
        $helene = $this->createInvestor('Hélène Durand', 'h.durand@example.com');
        $paul = $this->createInvestor('Paul Noël', 'paul_n@example.com');

        // Une minute entre chaque création, pour que le tri soit vérifiable.
        $this->ids['helene-epargne'] = $this->createSubscription($epargne, $helene)->getId();
        self::mockTime('+1 minute');
        $this->ids['helene-pierre'] = $this->createSubscription($pierre, $helene)->getId();
        self::mockTime('+1 minute');
        $this->ids['paul-epargne'] = $this->createSubscription($epargne, $paul)->getId();

        $this->epargneId = $epargne->getId();
        $this->api('POST', "/api/subscriptions/{$this->ids['helene-epargne']}/validate");
    }

    /**
     * Filtres, recherche et tri donnent les bons résultats, seuls ou combinés, avec un total juste.
     *
     * @param list<string> $expected
     */
    #[DataProvider('searches')]
    public function testFiltersCombineAndTotalIsRight(string $query, array $expected): void
    {
        $response = $this->api('GET', '/api/subscriptions?'.str_replace('{epargne}', (string) $this->epargneId, $query));

        self::assertResponseIsSuccessful();
        self::assertSame($expected, $this->names($response));
        self::assertSame(\count($expected), $response['totalItems']);
    }

    public static function searches(): array
    {
        return [
            'sans filtre, la plus récente d\'abord' => ['', ['paul-epargne', 'helene-pierre', 'helene-epargne']],
            'tri croissant' => ['order[createdAt]=asc', ['helene-epargne', 'helene-pierre', 'paul-epargne']],
            'tri décroissant' => ['order[createdAt]=desc', ['paul-epargne', 'helene-pierre', 'helene-epargne']],
            'statut' => ['status=PENDING', ['paul-epargne', 'helene-pierre']],
            'produit par id' => ['product={epargne}', ['paul-epargne', 'helene-epargne']],
            'produit par IRI' => ['product=/api/products/{epargne}', ['paul-epargne', 'helene-epargne']],
            'produit inconnu' => ['product=999', []],
            'q sans accent' => ['q=helene', ['helene-pierre', 'helene-epargne']],
            'q en majuscules accentuées' => ['q=HÉLÈNE', ['helene-pierre', 'helene-epargne']],
            'q accentué là où la base ne l\'est pas' => ['q=dùrand', ['helene-pierre', 'helene-epargne']],
            'q sur l\'email' => ['q=PAUL_N@', ['paul-epargne']],
            'q sur le produit' => ['q=epargne', ['paul-epargne', 'helene-epargne']],
            'q sans résultat' => ['q=inconnu', []],
            'q vide' => ['q=', ['paul-epargne', 'helene-pierre', 'helene-epargne']],
            'q avec % littéral' => ['q=%25', ['helene-pierre']],
            'q avec _ littéral' => ['q=_', ['paul-epargne']],
            'q et statut' => ['q=helene&status=PENDING', ['helene-pierre']],
            'q, statut, produit et tri' => ['q=e&status=PENDING&product={epargne}&order[createdAt]=asc', ['paul-epargne']],
        ];
    }

    /** La recherche fonctionne avec la pagination : bon total, bonne deuxième page. */
    public function testSearchCombinesWithPagination(): void
    {
        for ($i = 0; $i < 30; ++$i) {
            $this->createSubscription($this->em()->find(Product::class, $this->epargneId), $this->createInvestor("Zoé $i", "zoe$i@example.com"));
        }

        $page = $this->api('GET', '/api/subscriptions?q=epargne&page=2');

        self::assertSame(32, $page['totalItems']);
        self::assertCount(2, $page['member']);
    }

    /** Un filtre invalide donne un 422 plutôt qu'une liste non filtrée. */
    #[DataProvider('invalidQueries')]
    public function testInvalidFilterIsRefusedRatherThanIgnored(string $query): void
    {
        $this->api('GET', "/api/subscriptions?$query");

        self::assertResponseStatusCodeSame(422);
    }

    public static function invalidQueries(): array
    {
        return [
            'statut inconnu' => ['status=ARCHIVED'],
            'produit vide' => ['product='],
            'produit illisible' => ['product=abc'],
            'produit hors limite' => ['product=99999999999999999999'],
            'sens de tri inconnu' => ['order[createdAt]=hasard'],
        ];
    }

    /** Tous les paramètres de la liste apparaissent dans la documentation de l'API. */
    public function testParametersAreDocumented(): void
    {
        $this->client->request('GET', '/api/docs', server: ['HTTP_ACCEPT' => 'application/vnd.openapi+json']);
        $docs = json_decode($this->client->getResponse()->getContent(), true);

        $names = array_column($docs['paths']['/api/subscriptions']['get']['parameters'], 'name');
        self::assertSame([], array_diff(['status', 'product', 'order[createdAt]', 'q', 'page'], $names));
    }

    /** @return list<string> */
    private function names(array $response): array
    {
        $names = array_flip($this->ids);

        return array_map(static fn (array $subscription) => $names[$subscription['id']], $response['member']);
    }
}
