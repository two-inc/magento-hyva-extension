<?php
/**
 * Copyright © Two.inc All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Two\GatewayHyva\Model;

use Composer\InstalledVersions;
use Throwable;

/**
 * Adds the Hyvä theme and Hyvä Checkout versions to the X-Two-Client-Metadata
 * header the base module sends on every server-side call (ABN-649), so support
 * can see which storefront a shop runs without asking.
 *
 * Registered in etc/di.xml as a contributor of the base module's header
 * builder. It deliberately does not implement the base module's contributor
 * interface: on a base release without that interface, implementing it would
 * fail the DI compile, while a plain method is simply never called. The base
 * module calls any contributor that has this public method.
 *
 * The theme version is the Hyvä default theme package's, the one storefront
 * themes build on. The theme's PHP module is not used: Hyvä Checkout requires
 * it even on a Luma storefront, and its version can differ from the theme's.
 *
 * Versions come from Composer's installed registry. A package installed
 * another way (copied into app/code) has no entry, and its fields are left out.
 */
class ClientMetadataContributor
{
    private const THEME_PACKAGE = 'hyva-themes/magento2-default-theme';
    private const CHECKOUT_PACKAGE = 'hyva-themes/magento2-hyva-checkout';

    /**
     * @return array<string, string> header field name => value
     */
    public function getClientMetadata(): array
    {
        $fields = [];
        $themeVersion = $this->installedVersion(self::THEME_PACKAGE);
        if ($themeVersion !== null) {
            $fields['theme_name'] = 'Hyva';
            $fields['theme_version'] = $themeVersion;
        }
        $checkoutVersion = $this->installedVersion(self::CHECKOUT_PACKAGE);
        if ($checkoutVersion !== null) {
            $fields['checkout_name'] = 'Hyva Checkout';
            $fields['checkout_version'] = $checkoutVersion;
        }
        return $fields;
    }

    /**
     * The package's installed version as Composer records it, e.g. `1.3.10`,
     * or null when Composer has no record of it. Never throws. Protected so a
     * test does not depend on what the runner happens to have installed.
     */
    protected function installedVersion(string $package): ?string
    {
        try {
            if (!class_exists(InstalledVersions::class) || !InstalledVersions::isInstalled($package)) {
                return null;
            }
            $version = InstalledVersions::getPrettyVersion($package);
        } catch (Throwable $e) {
            return null;
        }
        return is_string($version) && $version !== '' ? $version : null;
    }
}
