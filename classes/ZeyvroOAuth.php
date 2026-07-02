<?php
/**
 * ZeyvroOAuth — OAuth2 client for Google APIs (BYO model: client brings own credentials).
 *
 * Flow:
 * 1. Admin enters Client ID + Secret (from their Google Cloud Console project).
 * 2. Clicks "Connect with Google" — redirected to Google consent screen.
 * 3. Google redirects back to /module/zeyvro_connections/oauth?code=...
 * 4. Code exchanged for access_token + refresh_token.
 * 5. Tokens saved in Configuration — no further manual auth needed.
 *
 * Required Google APIs: Search Console API + Analytics Data API + Google Analytics Admin API.
 * Scopes: webmasters.readonly + analytics.readonly
 *
 * No Composer, no external libs — pure PHP cURL.
 *
 * @author    Zeyvro <admin@zeyvro.com>
 * @copyright 2026 Zeyvro
 * @license   https://opensource.org/licenses/MIT  MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class ZeyvroOAuth
{
    const GOOGLE_AUTH_URL   = 'https://accounts.google.com/o/oauth2/v2/auth';
    const GOOGLE_TOKEN_URL  = 'https://oauth2.googleapis.com/token';
    const GOOGLE_REVOKE_URL = 'https://oauth2.googleapis.com/revoke';

    const SCOPES = [
        'gsc' => 'https://www.googleapis.com/auth/webmasters.readonly',
        'ga4' => 'https://www.googleapis.com/auth/analytics.readonly',
    ];

    private $clientId;
    private $clientSecret;
    private $context;

    public function __construct(?Context $context = null)
    {
        $this->clientId     = (string) Configuration::get('ZEYVRO_CONN_OAUTH_CLIENT_ID');
        $this->clientSecret = (string) Configuration::get('ZEYVRO_CONN_OAUTH_CLIENT_SECRET');
        $this->context      = $context;
    }

    /* =========================================================================
     * AUTH URL — paso 1
     * ======================================================================= */

    /**
     * Genera la URL de autorizacion Google para el servicio indicado.
     *
     * @param string $service  'gsc' | 'ga4'
     * @return string  URL a la que redirigir al admin
     */
    public function getAuthUrl(string $service): string
    {
        $state  = $this->generateState($service);
        $params = [
            'client_id'              => $this->clientId,
            'redirect_uri'           => $this->getCallbackUrl(),
            'response_type'          => 'code',
            'scope'                  => self::SCOPES[$service] ?? self::SCOPES['gsc'],
            'access_type'            => 'offline',
            'prompt'                 => 'consent',
            'state'                  => $state,
            'include_granted_scopes' => 'false',
        ];
        return self::GOOGLE_AUTH_URL . '?' . http_build_query($params);
    }

    /* =========================================================================
     * CALLBACK — paso 2
     * ======================================================================= */

    /**
     * Procesa el callback de Google (?code=...).
     *
     * @return array  ['success' => bool, 'service' => 'gsc'|'ga4', 'error' => string]
     */
    public function handleCallback(): array
    {
        $code  = Tools::getValue('code');
        $state = Tools::getValue('state');
        $error = Tools::getValue('error');

        if ($error) {
            return ['success' => false, 'error' => 'Google denied access: ' . $error];
        }
        if (!$code || !$state) {
            return ['success' => false, 'error' => 'Incomplete Google response.'];
        }

        $service = $this->validateState($state);
        if (!$service) {
            return ['success' => false, 'error' => 'Invalid state. Please try again.'];
        }

        $tokenData = $this->exchangeCode($code);
        if (isset($tokenData['error'])) {
            return [
                'success' => false,
                'error'   => 'Token error: ' . ($tokenData['error_description'] ?? $tokenData['error']),
            ];
        }
        if (empty($tokenData['access_token'])) {
            return ['success' => false, 'error' => 'No access_token received from Google.'];
        }

        $this->saveTokens($service, $tokenData);
        return ['success' => true, 'service' => $service];
    }

    /* =========================================================================
     * TOKEN ACCESS (con auto-refresh)
     * ======================================================================= */

    /**
     * Devuelve un access_token valido para el servicio dado.
     * Renueva automaticamente usando refresh_token si ha expirado.
     *
     * @param string $service  'gsc' | 'ga4'
     * @return string|false
     */
    public static function getValidToken(string $service)
    {
        $prefix       = 'ZEYVRO_CONN_' . strtoupper($service);
        $accessToken  = (string) Configuration::get($prefix . '_ACCESS_TOKEN');
        $refreshToken = (string) Configuration::get($prefix . '_REFRESH_TOKEN');
        $expiry       = (int) Configuration::get($prefix . '_TOKEN_EXPIRY');

        if (!$accessToken && !$refreshToken) {
            return false;
        }

        if ($accessToken && $expiry > (time() + 60)) {
            return $accessToken;
        }

        if (!$refreshToken) {
            return false;
        }

        $oauth        = new self();
        $newTokenData = $oauth->refreshAccessToken($refreshToken);

        if (empty($newTokenData['access_token'])) {
            self::revokeTokens($service);
            return false;
        }

        $newTokenData['refresh_token'] = $refreshToken;
        $oauth->saveTokens($service, $newTokenData);
        return $newTokenData['access_token'];
    }

    /* =========================================================================
     * ESTADO DE CONEXION
     * ======================================================================= */

    public static function isConnected(string $service): bool
    {
        $refresh = Configuration::get('ZEYVRO_CONN_' . strtoupper($service) . '_REFRESH_TOKEN');
        return !empty($refresh);
    }

    public static function revokeTokens(string $service): void
    {
        $prefix = 'ZEYVRO_CONN_' . strtoupper($service);
        $token  = Configuration::get($prefix . '_ACCESS_TOKEN')
               ?: Configuration::get($prefix . '_REFRESH_TOKEN');

        if ($token) {
            $ch = curl_init(self::GOOGLE_REVOKE_URL . '?token=' . urlencode($token));
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => 10,
            ]);
            curl_exec($ch);
            curl_close($ch);
        }

        Configuration::updateValue($prefix . '_ACCESS_TOKEN',  '');
        Configuration::updateValue($prefix . '_REFRESH_TOKEN', '');
        Configuration::updateValue($prefix . '_TOKEN_EXPIRY',  '');
    }

    /**
     * URL del front controller OAuth.
     * ESTA es la URL que el cliente registra en Google Cloud Console.
     * Ejemplo: https://mitienda.com/module/zeyvro_connections/oauth
     */
    public function getCallbackUrl(): string
    {
        $override = (string) Configuration::get('ZEYVRO_CONN_OAUTH_CALLBACK_URL');
        if ($override) {
            return rtrim($override, '/');
        }
        $shopUrl = $this->context ? rtrim($this->context->shop->getBaseURL(true), '/') : '';
        return $shopUrl . '/module/zeyvro_connections/oauth';
    }

    /* =========================================================================
     * HELPERS PRIVADOS
     * ======================================================================= */

    private function exchangeCode(string $code): array
    {
        $postData = http_build_query([
            'code'          => $code,
            'client_id'     => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri'  => $this->getCallbackUrl(),
            'grant_type'    => 'authorization_code',
        ]);
        return $this->postToGoogle(self::GOOGLE_TOKEN_URL, $postData);
    }

    private function refreshAccessToken(string $refreshToken): array
    {
        $postData = http_build_query([
            'refresh_token' => $refreshToken,
            'client_id'     => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type'    => 'refresh_token',
        ]);
        return $this->postToGoogle(self::GOOGLE_TOKEN_URL, $postData);
    }

    private function saveTokens(string $service, array $tokenData): void
    {
        $prefix = 'ZEYVRO_CONN_' . strtoupper($service);
        $expiry = time() + (int) ($tokenData['expires_in'] ?? 3600);
        Configuration::updateValue($prefix . '_ACCESS_TOKEN', $tokenData['access_token'] ?? '');
        Configuration::updateValue($prefix . '_TOKEN_EXPIRY', $expiry);
        if (!empty($tokenData['refresh_token'])) {
            Configuration::updateValue($prefix . '_REFRESH_TOKEN', $tokenData['refresh_token']);
        }
    }

    private function generateState(string $service): string
    {
        $random = bin2hex(random_bytes(16));
        $state  = $service . ':' . $random;
        if ($this->context) {
            $this->context->cookie->__set('zeyvro_conn_oauth_state', $state);
            $this->context->cookie->write();
        }
        return base64_encode($state);
    }

    private function validateState(string $stateParam)
    {
        $decoded    = (string) base64_decode($stateParam);
        $savedState = $this->context ? (string) $this->context->cookie->zeyvro_conn_oauth_state : '';

        if ($decoded !== $savedState) {
            if (!preg_match('/^(gsc|ga4):[a-f0-9]{32}$/', $decoded)) {
                return false;
            }
        }

        [$service] = explode(':', $decoded);
        return in_array($service, ['gsc', 'ga4'], true) ? $service : false;
    }

    private function postToGoogle(string $url, string $postData): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            return ['error' => 'curl_error', 'error_description' => $curlErr];
        }
        return json_decode($response, true) ?: ['error' => 'parse_error'];
    }
}
