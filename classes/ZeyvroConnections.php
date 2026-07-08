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

    public static function getGSCIndex(): ?ZeyvroGSCIndex
    {
        return Zeyvro_connections::getGSCIndex();
    }

    public static function getAI(string $provider): string
    {
        return Zeyvro_connections::getAI($provider);
    }

    public static function getLlmClient(string $provider): ?LlmProviderInterface
    {
        return Zeyvro_connections::getLlmClient($provider);
    }
}
