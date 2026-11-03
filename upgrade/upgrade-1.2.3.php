<?php
/**
 * Upgrade 1.2.3: el tipo de objeto de addLog() solo lleva letras (PS 8.0.x rechaza el guion bajo).
 *
 * @author    Zeyvro <hello@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/AFL-3.0 AFL-3.0
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Upgrade to version 1.2.3
 * Summary: no schema or configuration changes (PHP only). Idempotent.
 */
function upgrade_module_1_2_3(Module $module): bool
{
    return true;
}
