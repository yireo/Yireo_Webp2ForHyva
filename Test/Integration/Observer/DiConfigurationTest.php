<?php declare(strict_types=1);

namespace Yireo\Webp2ForHyva\Test\Integration\Observer;

use Magento\Framework\Event\ObserverInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\Webp2ForHyva\Observer\AddUrlWebpToGraphqlQuery;

/**
 * @magentoAppArea frontend
 */
class DiConfigurationTest extends TestCase
{
    public function testObserverCanBeInstantiated(): void
    {
        $observer = Bootstrap::getObjectManager()->get(AddUrlWebpToGraphqlQuery::class);

        $this->assertInstanceOf(ObserverInterface::class, $observer);
    }
}
