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

    public static function searches(): iterable
    {
        yield 'sans filtre, la plus récente d\'abord' => ['', ['paul-epargne', 'helene-pierre', 'helene-epargne']];
        yield 'tri croissant' => ['order[createdAt]=asc', ['helene-epargne', 'helene-pierre', 'paul-epargne']];
        yield 'tri décroissant' => ['order[createdAt]=desc', ['paul-epargne', 'helene-pierre', 'helene-epargne']];
        yield 'statut' => ['status=PENDING', ['paul-epargne', 'helene-pierre']];
        yield 'produit par id' => ['product={epargne}', ['paul-epargne', 'helene-epargne']];
        yield 'produit par IRI' => ['product=/api/products/{epargne}', ['paul-epargne', 'helene-epargne']];
        yield 'produit inconnu' => ['product=999', []];
        yield 'q sans accent' => ['q=helene', ['helene-pierre', 'helene-epargne']];
        yield 'q en majuscules accentuées' => ['q=HÉLÈNE', ['helene-pierre', 'helene-epargne']];
        yield 'q accentué là où la base ne l\'est pas' => ['q=dùrand', ['helene-pierre', 'helene-epargne']];
        yield 'q sur l\'email' => ['q=PAUL_N@', ['paul-epargne']];
        yield 'q sur le produit' => ['q=epargne', ['paul-epargne', 'helene-epargne']];
        yield 'q sans résultat' => ['q=inconnu', []];
        yield 'q vide' => ['q=', ['paul-epargne', 'helene-pierre', 'helene-epargne']];
        yield 'q avec % littéral' => ['q=%25', ['helene-pierre']];
        yield 'q avec _ littéral' => ['q=_', ['paul-epargne']];
        yield 'q et statut' => ['q=helene&status=PENDING', ['helene-pierre']];
        yield 'q, statut, produit et tri' => ['q=e&status=PENDING&product={epargne}&order[createdAt]=asc', ['paul-epargne']];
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

    public static function invalidQueries(): iterable
    {
        yield 'statut inconnu' => ['status=ARCHIVED'];
        yield 'produit vide' => ['product='];
        yield 'produit illisible' => ['product=abc'];
        yield 'produit hors limite' => ['product=99999999999999999999'];
        yield 'sens de tri inconnu' => ['order[createdAt]=hasard'];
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
