<?php
/**
 * Zeyvro PrestaShop Module
 *
 * @author    Zeyvro <admin@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/MIT  MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * v1.2.8 — Compatibilidad con PrestaShop 9.2.1: `ps_versions_compliancy` sube su máximo de 9.2.0 a 9.2.1.
 * Aquí no hay nada que migrar: ni base de datos, ni hooks, ni configuración.
 *
 * Idempotente: re-ejecutarlo es inocuo.
 */
function upgrade_module_1_2_8($module)
{
    return true;
}
