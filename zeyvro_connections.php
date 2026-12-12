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

require_once dirname(__FILE__) . '/classes/ZeyvroModuleTrait.php';
require_once dirname(__FILE__) . '/classes/ZeyvroPhoneHome.php';
require_once dirname(__FILE__) . '/classes/ZeyvroCache.php';
require_once dirname(__FILE__) . '/classes/ZeyvroOAuth.php';
require_once dirname(__FILE__) . '/classes/ZeyvroGSC.php';
require_once dirname(__FILE__) . '/classes/ZeyvroGSCIndex.php';
require_once dirname(__FILE__) . '/classes/ZeyvroGA4.php';
require_once dirname(__FILE__) . '/classes/LlmProviderInterface.php';
require_once dirname(__FILE__) . '/classes/LlmGeminiProvider.php';
require_once dirname(__FILE__) . '/classes/LlmOpenAiProvider.php';
require_once dirname(__FILE__) . '/classes/LlmClaudeProvider.php';
require_once dirname(__FILE__) . '/classes/ZeyvroConnections.php';

class Zeyvro_connections extends Module
{
    use ZeyvroModuleTrait;

    public const ZV_TAB_CLASS = 'AdminZeyvroConnections';
    public const ZV_TAB_NAME = 'Connections';
    public const ZV_TAB_ICON = 'link';
    public const ZV_ADS_VARIANT = 'free';
    public const ZV_LICENSE_TYPE = 'free';
    public const ZV_SCHEMA_TABV = 'A';
    public const ZV_SCHEMA_KEY = 'ZEYVRO_CONN_TABV';
    public const PROMO_REMOTE_ENABLED = true;

    public function __construct()
    {
        $this->name = 'zeyvro_connections';
        $this->tab = 'analytics_stats';
        $this->version = '1.2.10';
        $this->author = 'Zeyvro';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '9.2.1'];

        parent::__construct();

        $this->displayName = $this->l('Zeyvro Connections');
        $this->description = $this->l(
            'Google OAuth hub (GSC/GA4) and AI keys manager for Zeyvro modules.'
        );
        $this->confirmUninstall = $this->l('Sure? Tokens and keys will NOT be deleted.');

        if (defined('_PS_ADMIN_DIR_') && !defined('ZEYVROCONNECTIONS_UPGRADING')) {
            $this->runAutoUpgrade();
        }
    }

    /* =========================================================================
     * INSTALL / UNINSTALL
     * ======================================================================= */

    public function install(): bool
    {
        $ok = parent::install()
            && $this->registerHook('displayDashboardTop')
            && $this->installModuleGroups()
            && $this->installBase()
            && $this->installConfig()
            && ZeyvroCache::installSql();
        if ($ok) {
            // lista 1 (#670): aviso con dominio y versiones; nunca hace fallar la instalación.
            (new ZeyvroPhoneHome($this, $this->context))->sendInstallNotice('install');
        }

        return $ok;
    }

    public function uninstall(): bool
    {
        // PRESERVATIVO: tokens y claves sobreviven al uninstall.
        // La cache (datos transitorios, no credenciales) SI se limpia.
        // Limpieza completa manual de config keys: ver sql/uninstall.sql.
        ZeyvroCache::uninstallSql();
        $this->uninstallBase();
        $this->unregisterHook('displayDashboardTop');

        return parent::uninstall();
    }

    private function installModuleGroups(): bool
    {
        $groups = Group::getGroups((int) $this->context->language->id);
        foreach ($groups as $group) {
            $exists = (int) Db::getInstance()->getValue(
                'SELECT `id_module` FROM `' . _DB_PREFIX_ . 'module_group`
                 WHERE `id_module` = ' . (int) $this->id
                . ' AND `id_group` = ' . (int) $group['id_group']
            );
            if (!$exists) {
                Db::getInstance()->execute(
                    'INSERT IGNORE INTO `' . _DB_PREFIX_ . 'module_group`
                     (`id_module`, `id_group`) VALUES ('
                    . (int) $this->id . ', ' . (int) $group['id_group'] . ')'
                );
            }
        }

        return true;
    }

    private function installConfig(): bool
    {
        if (defined('_PS_ADMIN_DIR_')) {
            $adminDir = str_replace(_PS_ROOT_DIR_ . DIRECTORY_SEPARATOR, '', _PS_ADMIN_DIR_);
            Configuration::updateValue('ZEYVRO_CONN_ADMIN_DIR', $adminDir);
        }

        return true;
    }

    public function getContent()
    {
        Tools::redirectAdmin(
            $this->context->link->getAdminLink('AdminZeyvroConnections')
        );
    }

    /* =========================================================================
     * HOOKS
     * ======================================================================= */

    /**
     * Tarjeta "Tus numeros de Google" en el escritorio del BO (read-only).
     * Solo se muestra si GSC y/o GA4 estan conectados.
     */
    public function hookDisplayDashboardTop($params): string
    {
        if (!$this->context->controller instanceof AdminDashboardController) {
            return '';
        }

        $gscConnected = ZeyvroOAuth::isConnected('gsc');
        $ga4Connected = ZeyvroOAuth::isConnected('ga4');

        if (!$gscConnected && !$ga4Connected) {
            return '';
        }

        $gscData = $gscConnected ? $this->zvFetchGscSummary() : [];
        $ga4Data = $ga4Connected ? $this->zvFetchGa4Summary() : [];

        $this->context->smarty->assign([
            'zeyvro_conn_gsc_connected' => $gscConnected,
            'zeyvro_conn_ga4_connected' => $ga4Connected,
            'zeyvro_conn_gsc' => $gscData,
            'zeyvro_conn_ga4' => $ga4Data,
            'zeyvro_conn_admin_url' => $this->context->link->getAdminLink('AdminZeyvroConnections'),
        ]);

        return $this->display(__FILE__, 'views/templates/admin/panel_dashboard.tpl');
    }

    /* =========================================================================
     * CONTRATO PUBLICO — modulos de pago consumen estas llamadas estaticas
     *
     * Uso en modulos de pago (Modelo B — OPCIONAL, no dependencia dura):
     *   if (Module::isInstalled('zeyvro_connections')) {
     *       require_once _PS_MODULE_DIR_ . 'zeyvro_connections/zeyvro_connections.php';
     *       $gsc = ZeyvroConnections::getGSC();  // ZeyvroGSC|null
     *       $gscIndex = ZeyvroConnections::getGSCIndex();  // ZeyvroGSCIndex|null
     *       $ga4 = ZeyvroConnections::getGA4();  // ZeyvroGA4|null
     *       $key = ZeyvroConnections::getAI('gemini');  // string
     *       $llm = ZeyvroConnections::getLlmClient('gemini');  // LlmProviderInterface|null
     *   }
     * ======================================================================= */

    /**
     * Devuelve ZeyvroGSC listo para usar, o null si no conectado.
     */
    public static function getGSC(): ?ZeyvroGSC
    {
        static $instance = null;
        if ($instance === null) {
            $dir = dirname(__FILE__);
            if (!class_exists('ZeyvroOAuth', false)) {
                require_once $dir . '/classes/ZeyvroOAuth.php';
            }
            if (!class_exists('ZeyvroGSC', false)) {
                require_once $dir . '/classes/ZeyvroGSC.php';
            }
            $gsc = new ZeyvroGSC();
            $instance = $gsc->isConnected() ? $gsc : false;
        }

        return $instance ?: null;
    }

    /**
     * Devuelve ZeyvroGSCIndex (URL Inspection API) listo para usar, o null si GSC no conectado.
     */
    public static function getGSCIndex(): ?ZeyvroGSCIndex
    {
        static $instance = null;
        if ($instance === null) {
            $dir = dirname(__FILE__);
            if (!class_exists('ZeyvroOAuth', false)) {
                require_once $dir . '/classes/ZeyvroOAuth.php';
            }
            if (!class_exists('ZeyvroGSCIndex', false)) {
                require_once $dir . '/classes/ZeyvroGSCIndex.php';
            }
            $gscIndex = new ZeyvroGSCIndex();
            $instance = $gscIndex->isConnected() ? $gscIndex : false;
        }

        return $instance ?: null;
    }

    /**
     * Devuelve ZeyvroGA4 listo para usar, o null si no conectado.
     */
    public static function getGA4(): ?ZeyvroGA4
    {
        static $instance = null;
        if ($instance === null) {
            $dir = dirname(__FILE__);
            if (!class_exists('ZeyvroOAuth', false)) {
                require_once $dir . '/classes/ZeyvroOAuth.php';
            }
            if (!class_exists('ZeyvroGA4', false)) {
                require_once $dir . '/classes/ZeyvroGA4.php';
            }
            $ga4 = new ZeyvroGA4();
            $instance = $ga4->isConnected() ? $ga4 : false;
        }

        return $instance ?: null;
    }

    /**
     * Devuelve la clave API del proveedor IA indicado, o '' si no configurada.
     *
     * @param string $provider 'gemini' | 'openai' | 'claude'
     */
    public static function getAI(string $provider): string
    {
        $map = [
            'gemini' => 'ZEYVRO_CONN_AI_GEMINI_KEY',
            'openai' => 'ZEYVRO_CONN_AI_OPENAI_KEY',
            'claude' => 'ZEYVRO_CONN_AI_CLAUDE_KEY',
        ];
        $configKey = $map[$provider] ?? null;

        return $configKey ? (string) Configuration::get($configKey) : '';
    }

    /**
     * Devuelve un cliente LLM listo para usar (prompt+contexto -> texto), o null
     * si el proveedor no tiene clave configurada. NO toca getAI() existente.
     *
     * @param string $provider 'gemini' | 'openai' | 'claude'
     */
    public static function getLlmClient(string $provider): ?LlmProviderInterface
    {
        $dir = dirname(__FILE__);
        $classes = [
            'gemini' => 'LlmGeminiProvider',
            'openai' => 'LlmOpenAiProvider',
            'claude' => 'LlmClaudeProvider',
        ];
        $className = $classes[$provider] ?? null;
        if (!$className) {
            return null;
        }

        if (!class_exists('LlmProviderInterface', false)) {
            require_once $dir . '/classes/LlmProviderInterface.php';
        }
        if (!class_exists($className, false)) {
            require_once $dir . '/classes/' . $className . '.php';
        }

        $key = self::getAI($provider);
        $client = new $className($key);

        return $client->isConfigured() ? $client : null;
    }

    /* =========================================================================
     * HELPERS PRIVADOS — datos ligeros para el dashboard
     * ======================================================================= */

    private function zvFetchGscSummary(): array
    {
        try {
            $gsc = new ZeyvroGSC();
            $range = ZeyvroGSC::dateRange(28);
            $rows = $gsc->getSearchAnalytics($range['start'], $range['end'], ['query'], 10);
            if (!$rows) {
                return ['error' => true];
            }
            $totalClicks = $totalImpressions = 0;
            foreach ($rows as $row) {
                $totalClicks += $row['clicks'];
                $totalImpressions += $row['impressions'];
            }
            usort($rows, function ($a, $b) { return $b['clicks'] <=> $a['clicks']; });

            return [
                'clicks' => $totalClicks,
                'impressions' => $totalImpressions,
                'top_queries' => array_slice($rows, 0, 5),
                'site_url' => rtrim((string) Configuration::get('ZEYVRO_CONN_GSC_SITE_URL'), '/'),
            ];
        } catch (Throwable $e) {
            return ['error' => true];
        }
    }

    private function zvFetchGa4Summary(): array
    {
        try {
            $ga4 = new ZeyvroGA4();
            $range = ZeyvroGA4::dateRange(28);
            $rows = $ga4->runReport(
                [['name' => 'date']],
                [['name' => 'sessions'], ['name' => 'activeUsers']],
                $range['start'],
                $range['end'],
                [],
                32
            );
            if (!$rows) {
                return ['error' => true];
            }
            $sessions = $activeUsers = 0;
            foreach ($rows as $row) {
                $sessions += (int) ($row['sessions'] ?? 0);
                $activeUsers += (int) ($row['activeUsers'] ?? 0);
            }

            return [
                'sessions' => $sessions,
                'active_users' => $activeUsers,
                'property_id' => (string) Configuration::get('ZEYVRO_CONN_GA4_PROPERTY_ID'),
            ];
        } catch (Throwable $e) {
            return ['error' => true];
        }
    }

    /* =========================================================================
     * AUTO-UPGRADE §7.1 — identico en todos los modulos Zeyvro
     * ======================================================================= */

    private function runAutoUpgrade(): void
    {
        // v1.2.1 — En la gestión de módulos del BO (subir el ZIP, «Actualizar»…) el core ya ejecuta él mismo los
        // upgrade/*.php. Adelantarlos aquí hace que PS 9.1 los vea duplicados (Module::runUpgradeModule) y responda
        // status=false aunque la actualización se haya hecho. En el resto de peticiones del BO sigue igual: PS 9.0.0
        // no aplica los upgrade/*.php al subir el ZIP y es esto lo que lo cubre.
        if (self::isModuleManagerRequest()) {
            return;
        }

        try {
            $installed = (string) Configuration::get('ZEYVROCONNECTIONS_VERSION');
            if (!$installed || !preg_match('/^\d+\.\d+\.\d+$/', $installed)) {
                $installed = (string) Db::getInstance()->getValue(
                    'SELECT `version` FROM `' . _DB_PREFIX_ . 'module`
                     WHERE `name` = "zeyvro_connections"'
                );
            }
            if (!$installed || !preg_match('/^\d+\.\d+\.\d+$/', $installed)) {
                return;
            }
            $xmlPath = dirname(__FILE__) . '/config.xml';
            if (!file_exists($xmlPath)) {
                return;
            }
            $xml = @simplexml_load_file($xmlPath);
            if (!$xml) {
                return;
            }
            $target = (string) $xml->version;
            if (!preg_match('/^\d+\.\d+\.\d+$/', $target)) {
                return;
            }
            if (version_compare($installed, $target, '>=')) {
                return;
            }
            define('ZEYVROCONNECTIONS_UPGRADING', true);
            $scripts = glob(dirname(__FILE__) . '/upgrade/upgrade-*.php');
            if ($scripts) {
                usort($scripts, function ($a, $b) {
                    $va = preg_replace('/.*upgrade-(.+)\.php$/', '$1', $a);
                    $vb = preg_replace('/.*upgrade-(.+)\.php$/', '$1', $b);

                    return version_compare($va, $vb);
                });
                foreach ($scripts as $script) {
                    $sv = preg_replace('/.*upgrade-(.+)\.php$/', '$1', $script);
                    if (version_compare($sv, $installed, '>') && version_compare($sv, $target, '<=')) {
                        include_once $script;
                        $fn = 'upgrade_module_' . str_replace('.', '_', $sv);
                        if (function_exists($fn) && !$fn($this)) {
                            PrestaShopLogger::addLog(
                                'zeyvro_connections: upgrade script ' . $sv . ' failed',
                                3, null, 'ZeyvroConnections', 0, true
                            );

                            return;
                        }
                    }
                }
            }
            Configuration::updateValue('ZEYVROCONNECTIONS_VERSION', $target);
            Db::getInstance()->execute(
                'UPDATE `' . _DB_PREFIX_ . 'module` SET `version` = "' . pSQL($target) . '"
                 WHERE `name` = "zeyvro_connections"'
            );
            $this->ensureTabs();
            $this->clearAllCaches();
        } catch (Exception $e) {
            PrestaShopLogger::addLog(
                'zeyvro_connections auto-upgrade error: ' . $e->getMessage(),
                3, null, 'ZeyvroConnections', 0, true
            );
        }
    }

    /**
     * true = la petición actual es la gestión de módulos del BO (rutas Symfony /improve/modules/…:
     * admin_module_import, admin_module_manage_action, admin_module_manage_update_all…), donde
     * ModuleManager ya ejecuta los upgrade/*.php.
     */
    private static function isModuleManagerRequest(): bool
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';

        return strpos($uri, '/improve/modules/') !== false;
    }
}
