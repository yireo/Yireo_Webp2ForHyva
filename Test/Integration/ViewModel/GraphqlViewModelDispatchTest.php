<?php declare(strict_types=1);

namespace Yireo\Webp2ForHyva\Test\Integration\ViewModel;

use Hyva\GraphqlViewModel\ViewModel\GraphqlViewModel;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea frontend
 */
class GraphqlViewModelDispatchTest extends TestCase
{
    private const PLAIN_QUERY = '{ products(filter: {}) { items { sku small_image { url } } } }';
    private const UPSELL_QUERY = '{ products(filter: {}) { items { upsell_products { sku small_image { url } } } } }';

    public function testSliderQueryReceivesUrlWebp(): void
    {
        $query = $this->getViewModel()->query('slider_products_query', self::PLAIN_QUERY);

        $this->assertMatchesRegularExpression('/small_image\s*\{\s*url\s+url_webp\s*\}/', $query);
    }

    public function testLinkedSliderQueryReceivesUrlWebp(): void
    {
        $query = $this->getViewModel()->query(
            'slider_products_query',
            self::UPSELL_QUERY,
            ['type' => 'upsell', 'is_linked_product' => true]
        );

        $this->assertMatchesRegularExpression(
            '/upsell_products\s*\{\s*sku\s+small_image\s*\{\s*url\s+url_webp\s*\}/',
            $query
        );
    }

    public function testOtherQueryIdentifierIsLeftUntouched(): void
    {
        $query = $this->getViewModel()->query('product_list_query', self::PLAIN_QUERY);

        $this->assertSame(self::PLAIN_QUERY, $query);
    }

    public function testSliderQueryWithoutSmallImageIsLeftUntouched(): void
    {
        $original = '{ products(filter: {}) { items { sku name } } }';

        $this->assertSame($original, $this->getViewModel()->query('slider_products_query', $original));
    }

    private function getViewModel(): GraphqlViewModel
    {
        return Bootstrap::getObjectManager()->get(GraphqlViewModel::class);
    }
}
