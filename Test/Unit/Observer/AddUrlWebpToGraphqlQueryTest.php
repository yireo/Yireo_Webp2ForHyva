<?php declare(strict_types=1);

namespace Yireo\Webp2ForHyva\Test\Unit\Observer;

use Hyva\GraphqlViewModel\Model\GraphqlQueryEditor;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use stdClass;
use Yireo\Webp2ForHyva\Observer\AddUrlWebpToGraphqlQuery;

class AddUrlWebpToGraphqlQueryTest extends TestCase
{
    private const PLAIN_QUERY = '{ products(filter: {}) { items { sku small_image { url } } } }';
    private const LINKED_QUERY = '{ products(filter: {}) { items { related_products { sku small_image { url } } } } }';

    public function testAddsUrlWebpToNonLinkedProducts(): void
    {
        $query = $this->runObserver(self::PLAIN_QUERY, ['type' => '', 'is_linked_product' => false]);

        $this->assertMatchesRegularExpression('/small_image\s*\{\s*url\s+url_webp\s*\}/', $query);
        $this->assertStringNotContainsString('_products', $query);
    }

    public function testAddsUrlWebpToLinkedProducts(): void
    {
        $query = $this->runObserver(self::LINKED_QUERY, ['type' => 'related', 'is_linked_product' => true]);

        $this->assertMatchesRegularExpression(
            '/related_products\s*\{\s*sku\s+small_image\s*\{\s*url\s+url_webp\s*\}/',
            $query
        );
    }

    /**
     * @dataProvider linkTypeProvider
     */
    public function testAddsUrlWebpForEachLinkType(string $type): void
    {
        $linkedQuery = str_replace('related_products', $type . '_products', self::LINKED_QUERY);
        $query = $this->runObserver($linkedQuery, ['type' => $type, 'is_linked_product' => true]);

        $this->assertMatchesRegularExpression(
            '/' . $type . '_products\s*\{\s*sku\s+small_image\s*\{\s*url\s+url_webp\s*\}/',
            $query
        );
    }

    /**
     * @return array<string, string[]>
     */
    public static function linkTypeProvider(): array
    {
        return [
            'related' => ['related'],
            'crosssell' => ['crosssell'],
            'upsell' => ['upsell'],
        ];
    }

    public function testUnknownTypeFallsBackToNonLinkedPath(): void
    {
        $query = $this->runObserver(self::PLAIN_QUERY, ['type' => 'new', 'is_linked_product' => true]);

        $this->assertStringNotContainsString('new_products', $query);
        $this->assertMatchesRegularExpression('/small_image\s*\{\s*url\s+url_webp\s*\}/', $query);
    }

    public function testNonStringTypeFallsBackToNonLinkedPath(): void
    {
        $query = $this->runObserver(self::PLAIN_QUERY, ['type' => 123, 'is_linked_product' => true]);

        $this->assertMatchesRegularExpression('/small_image\s*\{\s*url\s+url_webp\s*\}/', $query);
    }

    public function testKnownTypeWithoutLinkedFlagFallsBackToNonLinkedPath(): void
    {
        $query = $this->runObserver(self::PLAIN_QUERY, ['type' => 'related', 'is_linked_product' => false]);

        $this->assertStringNotContainsString('related_products', $query);
        $this->assertMatchesRegularExpression('/small_image\s*\{\s*url\s+url_webp\s*\}/', $query);
    }

    /**
     * @dataProvider truthyLinkedFlagProvider
     */
    public function testTruthyLinkedFlagUsesLinkedPath(mixed $isLinkedProduct): void
    {
        $query = $this->runObserver(
            self::LINKED_QUERY,
            ['type' => 'related', 'is_linked_product' => $isLinkedProduct]
        );

        $this->assertMatchesRegularExpression(
            '/related_products\s*\{\s*sku\s+small_image\s*\{\s*url\s+url_webp\s*\}/',
            $query
        );
    }

    /**
     * @return array<string, mixed[]>
     */
    public static function truthyLinkedFlagProvider(): array
    {
        return [
            'string' => ['1'],
            'integer' => [1],
        ];
    }

    public function testExistingUrlWebpIsNotAddedTwice(): void
    {
        $query = $this->runObserver(
            '{ products(filter: {}) { items { small_image { url url_webp } } } }',
            []
        );

        $this->assertSame(1, substr_count($query, 'url_webp'));
    }

    public function testNamedOperationWithVariablesIsSupported(): void
    {
        $query = $this->runObserver(
            'query Slider($sku: String) { products(filter: {sku: {eq: $sku}}) { items { small_image { url } } } }',
            []
        );

        $this->assertStringContainsString('query Slider($sku: String)', $query);
        $this->assertMatchesRegularExpression('/small_image\s*\{\s*url\s+url_webp\s*\}/', $query);
    }

    public function testQueryWithoutSmallImageIsLeftUntouched(): void
    {
        $original = '{ products(filter: {}) { items { sku name } } }';

        $this->assertSame($original, $this->runObserver($original, []));
    }

    public function testLinkedQueryWithoutLinkedProductsIsLeftUntouched(): void
    {
        $original = self::PLAIN_QUERY;

        $query = $this->runObserver($original, ['type' => 'related', 'is_linked_product' => true]);

        $this->assertSame($original, $query);
        $this->assertStringNotContainsString('related_products', $query);
    }

    public function testQueryWithOnlyFragmentsIsLeftUntouched(): void
    {
        $original = 'fragment ImageFields on ProductImage { url }';

        $this->assertSame($original, $this->runObserver($original, []));
    }

    public function testInvalidQueryIsLeftUntouched(): void
    {
        $invalidQuery = '{ products( ';

        $this->assertSame($invalidQuery, $this->runObserver($invalidQuery, []));
    }

    public function testEditorExceptionLeavesQueryUntouched(): void
    {
        $queryEditor = $this->createMock(GraphqlQueryEditor::class);
        $queryEditor->method('addFieldIn')->willThrowException(new RuntimeException('Failure'));

        $container = new DataObject(['query' => self::PLAIN_QUERY]);
        (new AddUrlWebpToGraphqlQuery($queryEditor))->execute(new Observer(['gql_container' => $container]));

        $this->assertSame(self::PLAIN_QUERY, $container->getData('query'));
    }

    /**
     * @dataProvider invalidQueryValueProvider
     */
    public function testEmptyOrNonStringQueryIsIgnored(mixed $queryValue): void
    {
        $queryEditor = $this->createMock(GraphqlQueryEditor::class);
        $queryEditor->expects($this->never())->method('addFieldIn');

        $container = new DataObject(['query' => $queryValue]);
        (new AddUrlWebpToGraphqlQuery($queryEditor))->execute(new Observer(['gql_container' => $container]));

        $this->assertSame($queryValue, $container->getData('query'));
    }

    /**
     * @return array<string, mixed[]>
     */
    public static function invalidQueryValueProvider(): array
    {
        return [
            'empty string' => [''],
            'null' => [null],
            'integer' => [42],
        ];
    }

    /**
     * @dataProvider invalidContainerProvider
     */
    public function testInvalidContainerIsIgnored(mixed $container): void
    {
        $queryEditor = $this->createMock(GraphqlQueryEditor::class);
        $queryEditor->expects($this->never())->method('addFieldIn');

        $observer = new Observer(['gql_container' => $container]);
        (new AddUrlWebpToGraphqlQuery($queryEditor))->execute($observer);

        $this->assertSame($container, $observer->getData('gql_container'));
    }

    /**
     * @return array<string, mixed[]>
     */
    public static function invalidContainerProvider(): array
    {
        $object = new stdClass();
        $object->query = self::PLAIN_QUERY;

        return [
            'array' => [['query' => self::PLAIN_QUERY]],
            'stdClass' => [$object],
        ];
    }

    public function testMissingContainerDoesNotThrow(): void
    {
        $observer = new Observer([]);
        (new AddUrlWebpToGraphqlQuery(new GraphqlQueryEditor()))->execute($observer);

        $this->assertNull($observer->getData('gql_container'));
    }

    /**
     * @param array<string, mixed> $eventData
     */
    private function runObserver(string $query, array $eventData): string
    {
        $container = new DataObject(['query' => $query]);
        $observer = new Observer(array_merge($eventData, ['gql_container' => $container]));

        (new AddUrlWebpToGraphqlQuery(new GraphqlQueryEditor()))->execute($observer);

        return (string)$container->getData('query');
    }
}
