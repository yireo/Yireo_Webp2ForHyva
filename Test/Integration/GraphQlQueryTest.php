<?php declare(strict_types=1);

namespace Yireo\Webp2ForHyva\Test\Integration;

use Hyva\GraphqlViewModel\Model\GraphqlQueryEditor;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Yireo\IntegrationTestHelper\Test\Integration\GraphQlTestCase;
use Yireo\Webp2ForHyva\Observer\AddUrlWebpToGraphqlQuery;

class GraphQlQueryTest extends GraphQlTestCase
{
    /**
     * @magentoDataFixture Magento/Catalog/_files/product_simple_with_media_gallery_entries.php
     * @magentoAppArea graphql
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     * @magentoCache all disabled
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_webp2/settings/enabled 1
     * @magentoConfigFixture current_store dev/static/sign 0
     */
    public function testModifiedSliderQueryIsValid(): void
    {
        $query = $this->modifyQuery(
            '{ products(search: "Simple Product", pageSize: 1) { items { sku small_image { url } } } }',
            []
        );
        $this->assertStringContainsString('url_webp', $query);

        $data = $this->getValidData($query);
        $this->assertNotEmpty($data['products']['items'], 'No product items found');
        $this->assertArrayHasKey('url_webp', $data['products']['items'][0]['small_image']);
    }

    /**
     * @magentoDataFixture Magento/Catalog/_files/products_related.php
     * @magentoAppArea graphql
     * @magentoDbIsolation enabled
     * @magentoAppIsolation enabled
     * @magentoCache all disabled
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_webp2/settings/enabled 1
     * @magentoConfigFixture current_store dev/static/sign 0
     */
    public function testModifiedLinkedSliderQueryIsValid(): void
    {
        $query = $this->modifyQuery(
            '{ products(filter: {sku: {eq: "simple_with_cross"}}) '
            . '{ items { related_products { sku small_image { url } } } } }',
            ['type' => 'related', 'is_linked_product' => true]
        );
        $this->assertStringContainsString('url_webp', $query);

        $data = $this->getValidData($query);
        $this->assertNotEmpty($data['products']['items'], 'No product items found');
        $this->assertArrayHasKey('related_products', $data['products']['items'][0]);
        foreach ($data['products']['items'][0]['related_products'] ?? [] as $relatedProduct) {
            $this->assertArrayHasKey('url_webp', $relatedProduct['small_image']);
        }
    }

    /**
     * @param array<string, mixed> $eventData
     */
    private function modifyQuery(string $query, array $eventData): string
    {
        $container = new DataObject(['query' => $query]);
        $observer = new Observer(array_merge($eventData, ['gql_container' => $container]));
        (new AddUrlWebpToGraphqlQuery(new GraphqlQueryEditor()))->execute($observer);

        return (string)$container->getData('query');
    }

    /**
     * @return array<string, mixed>
     */
    private function getValidData(string $query): array
    {
        $data = $this->getGraphQlQueryData($query);
        $this->assertArrayNotHasKey('errors', $data, var_export($data, true));
        $this->assertArrayHasKey('data', $data, var_export($data, true));

        return $data['data'];
    }
}
