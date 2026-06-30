<?php
/**
 * ZeyvroConnections — API pública limpia del módulo zeyvro_connections.
 *
 * PrestaShop exige que la clase principal se llame igual que el módulo con
 * guion bajo (Zeyvro_connections). Esta facade expone el contrato estático
 * que consumen los módulos de pago sin acoplarse al nombre con underscore.
 *
 * Uso desde módulos de pago:
 *   if (Module::isInstalled('zeyvro_connections')) {
 *       require_once _PS_MODULE_DIR_ . 'zeyvro_connections/zeyvro_connections.php';
 *       $gsc = ZeyvroConnections::getGSC();            // ZeyvroGSC|null
 *       $ga4 = ZeyvroConnections::getGA4();            // ZeyvroGA4|null
 *       $key = ZeyvroConnections::getAI('gemini');     // string
 *   }
 *
 * @author    Zeyvro <admin@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/MIT  MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ZeyvroConnections
{
    public static function getGSC(): ?ZeyvroGSC
    {
        return Zeyvro_connections::getGSC();
    }

    public static function getGA4(): ?ZeyvroGA4
    {
        return Zeyvro_connections::getGA4();
    }

    public static function getAI(string $provider): string
    {
        return Zeyvro_connections::getAI($provider);
    }
}
