<?php
/**
 * OAuth callback front controller for zeyvro_connections.
 *
 * Receives Google OAuth2 callback at: https://yourstore.com/module/zeyvro_connections/oauth
 * This URL must be registered as an authorized redirect URI in Google Cloud Console.
 *
 * Bypasses maintenance mode — this route must respond 200 even when PS_SHOP_ENABLE=0.
 *
 * @author    Zeyvro <admin@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/MIT  MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'zeyvro_connections/classes/ZeyvroOAuth.php';

class Zeyvro_connectionsOauthModuleFrontController extends ModuleFrontController
{
    public $auth = false;
    public $ajax = false;

    public function checkAccess()
    {
        return true;
    }

    protected function isAllowedForMaintenanceMode()
    {
        return true;
    }

    public function displayMaintenancePage()
    {
        // Silenced — OAuth callback must reach initContent() even in maintenance mode.
    }

    public function initContent()
    {
        // Load employee from admin cookie so getAdminTokenLite works correctly.
        if (!isset($this->context->employee) || !$this->context->employee->id) {
            $cookie = new Cookie('psAdmin', '', null, null, null, true);
            if ($cookie->id_employee) {
                $this->context->employee = new Employee((int) $cookie->id_employee);
            }
        }

        $adminDir    = (string) Configuration::get('ZEYVRO_CONN_ADMIN_DIR') ?: 'admin';
        $shopBaseUrl = rtrim($this->context->shop->getBaseURL(true), '/');
        $token       = Tools::getAdminTokenLite('AdminZeyvroConnections');
        $adminUrl    = $shopBaseUrl . '/' . $adminDir
            . '/index.php?controller=AdminZeyvroConnections&token=' . $token;

        $code  = Tools::getValue('code');
        $error = Tools::getValue('error');

        if ($error || !$code) {
            $msg = urlencode('Google auth error: ' . ($error ?: 'No authorization code.'));
            Tools::redirectAdmin($adminUrl . '&oauth_error=' . $msg);
            return;
        }

        $oauth  = new ZeyvroOAuth($this->context);
        $result = $oauth->handleCallback();

        if ($result['success']) {
            $service = $result['service'];
            $label   = ($service === 'gsc') ? 'Search Console' : 'Google Analytics GA4';
            Tools::redirectAdmin($adminUrl . '&oauth_success=' . urlencode($label));
        } else {
            Tools::redirectAdmin($adminUrl . '&oauth_error=' . urlencode($result['error']));
        }
    }
}
