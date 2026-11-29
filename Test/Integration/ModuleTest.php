<?php declare(strict_types=1);

namespace Yireo\Webp2ForHyva\Test\Integration;

use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

class ModuleTest extends AbstractTestCase
{
    public function testModuleIsRegisteredAndEnabled(): void
    {
        $this->assertModuleIsRegistered('Yireo_Webp2ForHyva');
        $this->assertModuleIsEnabled('Yireo_Webp2ForHyva');
    }

    public function testRequiredModulesAreEnabled(): void
    {
        $this->assertModuleIsEnabled('Hyva_GraphqlViewModel');
        $this->assertModuleIsEnabled('Yireo_Webp2');
        $this->assertModuleIsEnabled('Yireo_Webp2GraphQl');
    }
}
