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

class ZeyvroOAuth
{
    public const GOOGLE_AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const GOOGLE_TOKEN_URL = 'https://oauth2.googleapis.com/token';
    public const GOOGLE_REVOKE_URL = 'https://oauth2.googleapis.com/revoke';

    public const SCOPES = [
        'gsc' => 'https://www.googleapis.com/auth/webmasters.readonly',
        'ga4' => 'https://www.googleapis.com/auth/analytics.readonly',
    ];

    private $clientId;
    private $clientSecret;
    private $context;

    public function __construct(?Context $context = null)
    {
        $this->clientId = (string) Configuration::get('ZEYVRO_CONN_OAUTH_CLIENT_ID');
        $this->clientSecret = (string) Configuration::get('ZEYVRO_CONN_OAUTH_CLIENT_SECRET');
        $this->context = $context;
    }

    /* =========================================================================
     * AUTH URL — paso 1
     * ======================================================================= */

    /**
     * Genera la URL de autorizacion Google para el servicio indicado.
     *
     * @param string $service 'gsc' | 'ga4'
     *
     * @return string URL a la que redirigir al admin
     */
    public function getAuthUrl(string $service): string
    {
        $state = $this->generateState($service);
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->getCallbackUrl(),
            'response_type' => 'code',
            'scope' => self::SCOPES[$service] ?? self::SCOPES['gsc'],
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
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
     * @param Cookie|null $sessionCookie cookie del Back Office del empleado, donde vive el state
     *
     * @return array ['success' => bool, 'service' => 'gsc'|'ga4', 'error' => string]
     */
    public function handleCallback(?Cookie $sessionCookie = null): array
    {
        $code = Tools::getValue('code');
        $state = Tools::getValue('state');
        $error = Tools::getValue('error');

        if ($error) {
            return ['success' => false, 'error' => 'Google denied access: ' . $error];
        }
        if (!$code || !$state) {
            return ['success' => false, 'error' => 'Incomplete Google response.'];
        }

        if ($sessionCookie === null && $this->context) {
            $sessionCookie = $this->context->cookie;
        }
        $service = $this->validateState((string) $state, $sessionCookie);
        if (!$service) {
            return ['success' => false, 'error' => 'Invalid state. Please try again.'];
        }

        $tokenData = $this->exchangeCode($code);
        if (isset($tokenData['error'])) {
            return [
                'success' => false,
                'error' => 'Token error: ' . ($tokenData['error_description'] ?? $tokenData['error']),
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
     * @param string $service 'gsc' | 'ga4'
     *
     * @return string|false
     */
    public static function getValidToken(string $service)
    {
        $prefix = 'ZEYVRO_CONN_' . strtoupper($service);
        $accessToken = (string) Configuration::get($prefix . '_ACCESS_TOKEN');
        $refreshToken = (string) Configuration::get($prefix . '_REFRESH_TOKEN');
        $expiry = (int) Configuration::get($prefix . '_TOKEN_EXPIRY');

        if (!$accessToken && !$refreshToken) {
            return false;
        }

        if ($accessToken && $expiry > (time() + 60)) {
            return $accessToken;
        }

        if (!$refreshToken) {
            return false;
        }

        $oauth = new self();
        $newTokenData = $oauth->refreshAccessToken($refreshToken);

        if (empty($newTokenData['access_token'])) {
            // Un fallo del refresco (sin red, 5xx, respuesta rota) NO borra la conexion.
            // Solo invalid_grant (RFC 6749 5.2: Google responde asi cuando el refresh token
            // esta revocado o caducado) la da por perdida.
            $error = substr((string) preg_replace('/[^a-z_]/', '', (string) ($newTokenData['error'] ?? 'unknown')), 0, 64);
            $revoked = ($error === 'invalid_grant');
            if ($revoked) {
                self::clearTokens($service);
            }
            PrestaShopLogger::addLog(
                'zeyvro_connections: ' . $service . ' token refresh failed (' . $error . '), '
                . ($revoked ? 'tokens cleared' : 'tokens kept'),
                2, null, 'zeyvro_connections', 0, true
            );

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
        $token = Configuration::get($prefix . '_ACCESS_TOKEN')
               ?: Configuration::get($prefix . '_REFRESH_TOKEN');

        if ($token) {
            $ch = curl_init(self::GOOGLE_REVOKE_URL . '?token=' . urlencode($token));
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 10,
            ]);
            curl_exec($ch);
            curl_close($ch);
        }

        self::clearTokens($service);
    }

    private static function clearTokens(string $service): void
    {
        $prefix = 'ZEYVRO_CONN_' . strtoupper($service);
        Configuration::updateValue($prefix . '_ACCESS_TOKEN', '');
        Configuration::updateValue($prefix . '_REFRESH_TOKEN', '');
        Configuration::updateValue($prefix . '_TOKEN_EXPIRY', '');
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
            'code' => $code,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $this->getCallbackUrl(),
            'grant_type' => 'authorization_code',
        ]);

        return $this->postToGoogle(self::GOOGLE_TOKEN_URL, $postData);
    }

    private function refreshAccessToken(string $refreshToken): array
    {
        $postData = http_build_query([
            'refresh_token' => $refreshToken,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'grant_type' => 'refresh_token',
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

    /**
     * State aleatorio, uno por servicio (el panel construye la URL de GSC y la de GA4 en la
     * misma peticion), guardado en la cookie del Back Office del empleado.
     */
    private function generateState(string $service): string
    {
        $state = $service . ':' . bin2hex(random_bytes(16));
        if ($this->context && $this->context->cookie) {
            $this->context->cookie->__set('zeyvro_conn_oauth_state_' . $service, $state);
            $this->context->cookie->write();
        }

        return base64_encode($state);
    }

    /**
     * El state del callback tiene que ser exactamente el guardado en la cookie del empleado.
     * Sin cookie, sin state guardado o distinto: se rechaza (no se tocan los tokens).
     *
     * @return string|false 'gsc' | 'ga4'
     */
    private function validateState(string $stateParam, ?Cookie $sessionCookie)
    {
        $decoded = (string) base64_decode($stateParam, true);
        if (!preg_match('/^(gsc|ga4):[a-f0-9]{32}$/', $decoded)) {
            return false;
        }
        [$service] = explode(':', $decoded);

        $saved = $sessionCookie ? (string) $sessionCookie->__get('zeyvro_conn_oauth_state_' . $service) : '';
        if ($saved === '' || !hash_equals($saved, $decoded)) {
            return false;
        }

        return $service;
    }

    private function postToGoogle(string $url, string $postData): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $response = curl_exec($ch);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            return ['error' => 'curl_error', 'error_description' => $curlErr];
        }

        return json_decode($response, true) ?: ['error' => 'parse_error'];
    }
}
