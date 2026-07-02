<?php
/**
 * Zeyvro Connections — Google OAuth hub (GSC/GA4) + AI keys for PrestaShop 8/9
 * Upgrade to 1.1.0: dynamic promo feed support (no schema changes)
 *
 * @author    Zeyvro <admin@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/MIT  MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade to version 1.1.0
 * Summary: No schema changes. Introduces PROMO_REMOTE_ENABLED flag and dynamic
 * promo feed (ZEYVRO_PROMO_FEED_CACHE / _TS Configuration keys, lazily initialized).
 */
function upgrade_module_1_1_0(Module $module): bool
{
    return true;
}
