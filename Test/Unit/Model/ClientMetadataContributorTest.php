<?php

declare(strict_types=1);

namespace Two\GatewayHyva\Test\Unit\Model;

use PHPUnit\Framework\TestCase;
use Two\GatewayHyva\Model\ClientMetadataContributor;

/**
 * ABN-649: the Hyvä theme and Hyvä Checkout versions join the base module's
 * X-Two-Client-Metadata header, each only when Composer knows the package.
 */
class ClientMetadataContributorTest extends TestCase
{
    private const DI_XML = __DIR__ . '/../../../etc/di.xml';

    /**
     * Given both Hyvä packages installed; Then both pairs of fields are added.
     */
    public function testBothVersionsAreAdded(): void
    {
        $this->assertSame(
            [
                'theme_name' => 'Hyva',
                'theme_version' => '1.3.10',
                'checkout_name' => 'Hyva Checkout',
                'checkout_version' => '1.2.0',
            ],
            $this->contributor([
                'hyva-themes/magento2-default-theme' => '1.3.10',
                'hyva-themes/magento2-hyva-checkout' => '1.2.0',
            ])->getClientMetadata()
        );
    }

    /**
     * Given Hyvä Checkout on a Luma theme; Then only the checkout pair is added.
     */
    public function testCheckoutWithoutTheHyvaTheme(): void
    {
        $this->assertSame(
            ['checkout_name' => 'Hyva Checkout', 'checkout_version' => '1.2.0'],
            $this->contributor([
                // Hyvä Checkout requires the theme's PHP module even on Luma;
                // that module is not the storefront theme and is not reported.
                'hyva-themes/magento2-theme-module' => '1.3.14',
                'hyva-themes/magento2-hyva-checkout' => '1.2.0',
            ])->getClientMetadata()
        );
    }

    /**
     * Given neither package known to Composer; Then nothing is added.
     */
    public function testNothingWhenComposerKnowsNeither(): void
    {
        $this->assertSame([], $this->contributor([])->getClientMetadata());
    }

    /**
     * The contributor must not implement the base module's interface: on a base
     * release without it, the DI compile would fail. The base module calls it
     * through the public method alone.
     */
    public function testItImplementsNoBaseInterface(): void
    {
        $this->assertSame([], class_implements(ClientMetadataContributor::class));
        $this->assertTrue((new \ReflectionMethod(ClientMetadataContributor::class, 'getClientMetadata'))->isPublic());
    }

    /**
     * Given etc/di.xml; Then it registers the contributor with the base
     * module's header builder, globally rather than for one area.
     */
    public function testDiXmlRegistersTheContributor(): void
    {
        $xml = simplexml_load_file(self::DI_XML);
        $this->assertNotFalse($xml, 'etc/di.xml must be valid XML');

        $items = $xml->xpath(
            "//type[@name='Two\\Gateway\\Service\\Api\\ClientMetadata']"
            . "/arguments/argument[@name='contributors']/item"
        );

        $this->assertCount(1, $items);
        $this->assertSame('object', (string)$items[0]->attributes('xsi', true)->type);
        $this->assertSame(ClientMetadataContributor::class, trim((string)$items[0]));
    }

    /**
     * @param array<string, string> $installed package => version
     */
    private function contributor(array $installed): ClientMetadataContributor
    {
        return new class ($installed) extends ClientMetadataContributor {
            /** @var array<string, string> */
            private $installed;

            /**
             * @param array<string, string> $installed
             */
            public function __construct(array $installed)
            {
                $this->installed = $installed;
            }

            protected function installedVersion(string $package): ?string
            {
                return $this->installed[$package] ?? null;
            }
        };
    }
}
