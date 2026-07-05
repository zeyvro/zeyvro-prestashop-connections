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
 * v1.1.6 — Tanda Trait Fase B4: fuente única del trait. Se revierte el
 * nombre exclusivo `ZeyvroConnectionsTrait` a `ZeyvroModuleTrait`
 * (canon FULL unificado, sha256 1c0a27c2...) para que este módulo cargue
 * exactamente la misma copia que el resto de módulos Zeyvro — cierra el
 * riesgo de version-skew del guard `trait_exists` (la primera copia que
 * carga gana para todos los módulos Zeyvro coinstalados). Sin cambios de
 * comportamiento observable. Idempotente: re-ejecutar es inocuo.
 */
function upgrade_module_1_1_6($module)
{
    $module->clearAllCaches();

    return true;
}
