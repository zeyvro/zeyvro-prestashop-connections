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
 * v1.2.0 — Base Search Intelligence: URL Inspection API (ZeyvroGSCIndex),
 * cache generica TTL (ZeyvroCache, tabla nueva zeyvro_connections_cache,
 * aplicada tambien a las llamadas GSC/GA4 existentes) e interfaz multi-LLM
 * (getLlmClient, nuevo metodo que NO reemplaza getAI()). Sin cambios en
 * OAuth, uninstall preservativo ni claves IA existentes.
 */
function upgrade_module_1_2_0(Module $module): bool
{
    if (!class_exists('ZeyvroCache', false)) {
        require_once dirname(__FILE__) . '/../classes/ZeyvroCache.php';
    }

    if (!ZeyvroCache::installSql()) {
        return false;
    }

    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }
    @Tools::clearSmartyCache();
    @Media::clearCache();

    return true;
}
