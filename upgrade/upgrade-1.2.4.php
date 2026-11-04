<?php
/**
 * Upgrade 1.2.4: declara compatibilidad hasta PrestaShop 9.2.0.
 *
 * @author    Zeyvro <hello@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/AFL-3.0 AFL-3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade to version 1.2.4
 * Summary: no schema or configuration changes (PHP only). Idempotent.
 */
function upgrade_module_1_2_4(Module $module): bool
{
    return true;
}
