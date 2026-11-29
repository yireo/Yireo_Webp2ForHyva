<?php declare(strict_types=1);

namespace Yireo\Webp2ForHyva\Test\Integration;

use Magento\Framework\Config\ScopeInterface;
use Magento\Framework\Event\Config\Data as EventConfigData;
use Magento\Framework\Event\ConfigInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;
use Yireo\Webp2ForHyva\Observer\AddUrlWebpToGraphqlQuery;

/**
 * @magentoAppArea frontend
 */
class ObserverRegistrationTest extends TestCase
{
    private const EVENT_NAME = 'hyva_graphql_render_before_slider_products_query';
    private const OBSERVER_NAME = 'Yireo_Webp2ForHyva::addUrlWebpToGraphqlQuery';

    public function testObserverIsRegisteredForSliderQueryEvent(): void
    {
        $eventConfig = Bootstrap::getObjectManager()->get(ConfigInterface::class);
        $this->assertInstanceOf(ConfigInterface::class, $eventConfig);

        $observers = $eventConfig->getObservers(self::EVENT_NAME);

        $this->assertArrayHasKey(self::OBSERVER_NAME, $observers);
        $this->assertSame(
            AddUrlWebpToGraphqlQuery::class,
            ltrim($observers[self::OBSERVER_NAME]['instance'], '\\')
        );
    }

    public function testObserverIsRegisteredInFrontendArea(): void
    {
        $this->assertArrayHasKey(self::OBSERVER_NAME, $this->getObserversForArea('frontend'));
    }

    /**
     * @dataProvider otherAreaProvider
     */
    public function testObserverIsNotRegisteredInOtherAreas(string $area): void
    {
        $this->assertArrayNotHasKey(self::OBSERVER_NAME, $this->getObserversForArea($area));
    }

    /**
     * @return array<string, string[]>
     */
    public static function otherAreaProvider(): array
    {
        return [
            'global' => ['global'],
            'adminhtml' => ['adminhtml'],
            'graphql' => ['graphql'],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getObserversForArea(string $area): array
    {
        $objectManager = Bootstrap::getObjectManager();
        $configScope = $objectManager->get(ScopeInterface::class);
        $originalScope = $configScope->getCurrentScope();

        try {
            $configScope->setCurrentScope($area);
            return $objectManager->create(EventConfigData::class)->get(self::EVENT_NAME) ?? [];
        } finally {
            $configScope->setCurrentScope($originalScope);
        }
    }
}
