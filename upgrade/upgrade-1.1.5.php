<?php
/**
 * Zeyvro Connections — Google OAuth hub (GSC/GA4) + AI keys for PrestaShop 8/9
 * Upgrade to 1.1.5: CURLOPT_CONNECTTIMEOUT + opcache_reset removed (no schema changes)
 *
 * @author    Zeyvro <admin@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/MIT  MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade to version 1.1.5
 * Summary: No schema changes. Stability fixes — all curl calls now declare
 * CURLOPT_CONNECTTIMEOUT => 5 to prevent FPM-worker exhaustion on slow
 * Google/AI endpoints. opcache_reset() removed from clearAllCaches().
 */
function upgrade_module_1_1_5(Module $module): bool
{
    return true;
}
