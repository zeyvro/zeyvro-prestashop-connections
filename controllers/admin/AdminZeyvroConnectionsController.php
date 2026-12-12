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

require_once _PS_MODULE_DIR_ . 'zeyvro_connections/classes/ZeyvroOAuth.php';
require_once _PS_MODULE_DIR_ . 'zeyvro_connections/classes/ZeyvroGSC.php';
require_once _PS_MODULE_DIR_ . 'zeyvro_connections/classes/ZeyvroGA4.php';

/**
 * @property Zeyvro_connections $module
 */
class AdminZeyvroConnectionsController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $this->meta_title = $this->l('Zeyvro Connections');
    }

    /**
     * PS8/PS9 compatibility: ModuleAdminControllerCore::l() removed in PS9.
     * Signature must match PS8 parent to avoid Compile Error on PS8.
     */
    public function l($string, $class = null, $addslashes = false, $htmlentities = true): string
    {
        return $this->module->l($string);
    }

    public function postProcess(): void
    {
        if (Tools::isSubmit('submitZeyvroConnOAuth')) {
            $this->saveOAuthCredentials();
        }
        if (Tools::isSubmit('submitZeyvroConnGscSite')) {
            $this->saveGscSite();
        }
        if (Tools::isSubmit('submitZeyvroConnGa4Property')) {
            $this->saveGa4Property();
        }
        if (Tools::isSubmit('submitZeyvroConnAiKeys')) {
            $this->saveAiKeys();
        }
        if (Tools::isSubmit('disconnectGsc')) {
            ZeyvroOAuth::revokeTokens('gsc');
            $this->confirmations[] = $this->l('Google Search Console disconnected.');
        }
        if (Tools::isSubmit('disconnectGa4')) {
            ZeyvroOAuth::revokeTokens('ga4');
            $this->confirmations[] = $this->l('Google Analytics GA4 disconnected.');
        }
        if (Tools::isSubmit('testAiKey')) {
            $this->zvHandleAiTest();
        }
        parent::postProcess();
    }

    public function initContent(): void
    {
        parent::initContent();

        // v1.2.6 — aviso de instalación de Zeyvro: solo con consentimiento expreso (casilla sin marcar por defecto).
        // v1.2.10 — con el OPcache de PROD, tras subir el ZIP el .php principal viejo puede seguir en caché sin su
        // require_once: el controlador carga la clase él mismo (smoke 2026-12-12: HTTP 500 ClassNotFound al actualizar).
        if (!class_exists('ZeyvroPhoneHome', false)) {
            require_once dirname(__DIR__, 2) . '/classes/ZeyvroPhoneHome.php';
        }
        $phoneHome = new ZeyvroPhoneHome($this->module, $this->context);
        $phRes = $phoneHome->process((bool) $this->access('edit'));
        $this->confirmations = array_merge($this->confirmations, $phRes['confirmations']);
        $this->errors = array_merge($this->errors, $phRes['errors']);

        $oauth = new ZeyvroOAuth($this->context);

        // OAuth success/error messages from callback redirect
        if ($success = Tools::getValue('oauth_success')) {
            $this->confirmations[] = $this->l('Connected successfully:') . ' ' . htmlspecialchars($success, ENT_QUOTES);
        }
        if ($error = Tools::getValue('oauth_error')) {
            $this->errors[] = htmlspecialchars(urldecode($error), ENT_QUOTES);
        }

        $gscConnected = ZeyvroOAuth::isConnected('gsc');
        $ga4Connected = ZeyvroOAuth::isConnected('ga4');

        $gscSites = $gscConnected ? (new ZeyvroGSC())->getVerifiedSites() : [];
        $ga4Props = $ga4Connected ? (new ZeyvroGA4())->getProperties() : [];

        $this->context->smarty->assign([
            'zeyvro_conn_client_id' => Configuration::get('ZEYVRO_CONN_OAUTH_CLIENT_ID'),
            'zeyvro_conn_callback_url' => $oauth->getCallbackUrl(),
            'zeyvro_conn_gsc_connected' => $gscConnected,
            'zeyvro_conn_ga4_connected' => $ga4Connected,
            'zeyvro_conn_gsc_site' => Configuration::get('ZEYVRO_CONN_GSC_SITE_URL'),
            'zeyvro_conn_ga4_property' => Configuration::get('ZEYVRO_CONN_GA4_PROPERTY_ID'),
            'zeyvro_conn_gsc_sites' => $gscSites,
            'zeyvro_conn_ga4_props' => $ga4Props,
            'zeyvro_conn_gsc_auth_url' => $oauth->getAuthUrl('gsc'),
            'zeyvro_conn_ga4_auth_url' => $oauth->getAuthUrl('ga4'),
            'zeyvro_conn_ai_gemini_set' => !empty(Configuration::get('ZEYVRO_CONN_AI_GEMINI_KEY')),
            'zeyvro_conn_ai_openai_set' => !empty(Configuration::get('ZEYVRO_CONN_AI_OPENAI_KEY')),
            'zeyvro_conn_ai_claude_set' => !empty(Configuration::get('ZEYVRO_CONN_AI_CLAUDE_KEY')),
            'zeyvro_conn_admin_link' => $this->context->link->getAdminLink('AdminZeyvroConnections'),
            'zeyvro_conn_token' => Tools::getAdminTokenLite('AdminZeyvroConnections'),
        ]);

        $this->content = $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . 'zeyvro_connections/views/templates/admin/panel_oauth.tpl'
        );
        $this->content .= $this->context->smarty->fetch(
            _PS_MODULE_DIR_ . 'zeyvro_connections/views/templates/admin/panel_health.tpl'
        );
        $this->content .= $phoneHome->render();
        $this->content .= $this->module->renderZeyvroAds();

        // Make content available after parent::initContent() has run
        $this->context->smarty->assign('content', $this->content);
    }

    /* =========================================================================
     * SAVE HANDLERS
     * ======================================================================= */

    private function saveOAuthCredentials(): void
    {
        $clientId = Tools::getValue('ZEYVRO_CONN_OAUTH_CLIENT_ID');
        $clientSecret = Tools::getValue('ZEYVRO_CONN_OAUTH_CLIENT_SECRET');
        // Secret vacio = se conserva el guardado, como promete el campo.
        $keepSecret = empty($clientSecret) && (string) Configuration::get('ZEYVRO_CONN_OAUTH_CLIENT_SECRET') !== '';

        if (empty($clientId) || (empty($clientSecret) && !$keepSecret)) {
            $this->errors[] = $this->l('Client ID and Client Secret are required.');

            return;
        }

        Configuration::updateValue('ZEYVRO_CONN_OAUTH_CLIENT_ID', pSQL($clientId));
        if (!$keepSecret) {
            Configuration::updateValue('ZEYVRO_CONN_OAUTH_CLIENT_SECRET', pSQL($clientSecret));
        }
        $this->confirmations[] = $this->l('OAuth credentials saved.');
    }

    private function saveGscSite(): void
    {
        $siteUrl = Tools::getValue('ZEYVRO_CONN_GSC_SITE_URL');
        Configuration::updateValue('ZEYVRO_CONN_GSC_SITE_URL', pSQL($siteUrl));
        $this->confirmations[] = $this->l('GSC site URL saved.');
    }

    private function saveGa4Property(): void
    {
        $propertyId = preg_replace('/[^0-9]/', '', Tools::getValue('ZEYVRO_CONN_GA4_PROPERTY_ID'));
        Configuration::updateValue('ZEYVRO_CONN_GA4_PROPERTY_ID', $propertyId);
        $this->confirmations[] = $this->l('GA4 property saved.');
    }

    private function saveAiKeys(): void
    {
        $keys = [
            'ZEYVRO_CONN_AI_GEMINI_KEY' => Tools::getValue('ZEYVRO_CONN_AI_GEMINI_KEY'),
            'ZEYVRO_CONN_AI_OPENAI_KEY' => Tools::getValue('ZEYVRO_CONN_AI_OPENAI_KEY'),
            'ZEYVRO_CONN_AI_CLAUDE_KEY' => Tools::getValue('ZEYVRO_CONN_AI_CLAUDE_KEY'),
        ];
        foreach ($keys as $key => $value) {
            if ($value !== false && $value !== '') {
                Configuration::updateValue($key, pSQL($value));
            }
        }
        $this->confirmations[] = $this->l('AI keys saved.');
    }

    /* =========================================================================
     * AI KEY TEST — llamada minima sin generacion de contenido
     * ======================================================================= */

    private function zvHandleAiTest(): void
    {
        $provider = Tools::getValue('provider');
        $result = $this->zvTestAiKey($provider);

        // Responder con JSON para el JS (peticion AJAX)
        if ($this->ajax) {
            header('Content-Type: application/json');
            exit(json_encode($result));
        }

        if ($result['valid']) {
            $this->confirmations[] = $this->l('API key is valid:') . ' ' . $provider;
        } else {
            $this->errors[] = $this->l('API key invalid:') . ' ' . $provider . ' — ' . $result['message'];
        }
    }

    /**
     * Validacion minima de clave IA por proveedor.
     * Llama al endpoint de listado de modelos — sin generar contenido.
     *
     * @param string $provider 'gemini' | 'openai' | 'claude'
     *
     * @return array ['valid' => bool, 'message' => string]
     */
    private function zvTestAiKey(string $provider): array
    {
        switch ($provider) {
            case 'gemini':
                return $this->zvTestGemini();
            case 'openai':
                return $this->zvTestOpenAI();
            case 'claude':
                return $this->zvTestClaude();
            default:
                return ['valid' => false, 'message' => 'Unknown provider.'];
        }
    }

    private function zvTestGemini(): array
    {
        $key = (string) Configuration::get('ZEYVRO_CONN_AI_GEMINI_KEY');
        if (!$key) {
            return ['valid' => false, 'message' => 'No key configured.'];
        }
        $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models?key=' . urlencode($key));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200) {
            return ['valid' => true, 'message' => 'OK'];
        }
        $data = $resp ? json_decode($resp, true) : [];
        $msg = $data['error']['message'] ?? ('HTTP ' . $code);

        return ['valid' => false, 'message' => $msg];
    }

    private function zvTestOpenAI(): array
    {
        $key = (string) Configuration::get('ZEYVRO_CONN_AI_OPENAI_KEY');
        if (!$key) {
            return ['valid' => false, 'message' => 'No key configured.'];
        }
        $ch = curl_init('https://api.openai.com/v1/models');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key],
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200) {
            return ['valid' => true, 'message' => 'OK'];
        }
        $data = $resp ? json_decode($resp, true) : [];
        $msg = $data['error']['message'] ?? ('HTTP ' . $code);

        return ['valid' => false, 'message' => $msg];
    }

    private function zvTestClaude(): array
    {
        $key = (string) Configuration::get('ZEYVRO_CONN_AI_CLAUDE_KEY');
        if (!$key) {
            return ['valid' => false, 'message' => 'No key configured.'];
        }
        $ch = curl_init('https://api.anthropic.com/v1/models');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'x-api-key: ' . $key,
                'anthropic-version: 2023-06-01',
            ],
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200) {
            return ['valid' => true, 'message' => 'OK'];
        }
        $data = $resp ? json_decode($resp, true) : [];
        $msg = $data['error']['message'] ?? ('HTTP ' . $code);

        return ['valid' => false, 'message' => $msg];
    }
}
