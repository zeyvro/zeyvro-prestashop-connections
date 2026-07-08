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

require_once dirname(__FILE__) . '/ZeyvroOAuth.php';
require_once dirname(__FILE__) . '/ZeyvroCache.php';

/**
 * ZeyvroGSCIndex - Google Search Console URL Inspection API client.
 *
 * Google no expone una "Index Coverage API" publica: el informe "Cobertura
 * del indice" de la UI de GSC no tiene endpoint propio. Lo unico real es la
 * URL Inspection API (urlInspection.index:inspect), que inspecciona UNA url
 * por llamada. Esta clase aproxima una vista de "cobertura" agregando los
 * resultados de inspeccionar un lote de URLs.
 *
 * Scope: reutiliza el token 'gsc' (webmasters.readonly) — la URL Inspection
 * API no requiere un scope distinto, no hace falta reconectar.
 */
class ZeyvroGSCIndex
{
    public const API_INSPECT = 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect';

    /** Limite defensivo por lote; la cuota real de Google es ~2000/dia y ~600/min por propiedad. */
    public const MAX_BATCH = 50;

    private $siteUrl;
    private $token;
    private $lastError;

    public function __construct()
    {
        $this->siteUrl = rtrim((string) Configuration::get('ZEYVRO_CONN_GSC_SITE_URL'), '/') . '/';
    }

    /* =========================================================================
     * CONEXION
     * ======================================================================= */

    private function connect(): bool
    {
        if ($this->token) {
            return true;
        }
        $token = ZeyvroOAuth::getValidToken('gsc');
        if (!$token) {
            $this->lastError = 'GSC not connected. Configure in Zeyvro > Connections.';

            return false;
        }
        $this->token = $token;

        return true;
    }

    public function isConnected(): bool
    {
        return ZeyvroOAuth::isConnected('gsc');
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /* =========================================================================
     * URL INSPECTION — una URL
     * ======================================================================= */

    /**
     * Inspecciona una URL concreta (indexado, robots, canonical, sitemap...).
     * Resultado cacheado: el estado de indexado no cambia minuto a minuto.
     *
     * @return array|false ['url','verdict','coverageState','indexingState',
     *                       'robotsTxtState','pageFetchState','lastCrawlTime',
     *                       'googleCanonical','userCanonical','sitemap','referringUrls','crawledAs']
     */
    public function inspectUrl(string $url)
    {
        if (!$this->connect()) {
            return false;
        }

        $cacheKey = 'gsc_inspect_' . md5($this->siteUrl . '|' . $url);

        return ZeyvroCache::remember($cacheKey, function () use ($url) {
            $response = $this->apiPost(self::API_INSPECT, [
                'inspectionUrl' => $url,
                'siteUrl' => $this->siteUrl,
            ]);

            if (!$response || isset($response['error'])) {
                $this->lastError = 'URL Inspection API error: ' . ($response['error']['message'] ?? 'Unknown');

                return false;
            }

            $idx = $response['inspectionResult']['indexStatusResult'] ?? [];
            if (!$idx) {
                $this->lastError = 'URL Inspection API: empty indexStatusResult.';

                return false;
            }

            return [
                'url' => $url,
                'verdict' => $idx['verdict'] ?? 'UNKNOWN',
                'coverageState' => $idx['coverageState'] ?? '',
                'indexingState' => $idx['indexingState'] ?? '',
                'robotsTxtState' => $idx['robotsTxtState'] ?? '',
                'pageFetchState' => $idx['pageFetchState'] ?? '',
                'lastCrawlTime' => $idx['lastCrawlTime'] ?? '',
                'googleCanonical' => $idx['googleCanonical'] ?? '',
                'userCanonical' => $idx['userCanonical'] ?? '',
                'sitemap' => $idx['sitemap'] ?? [],
                'referringUrls' => $idx['referringUrls'] ?? [],
                'crawledAs' => $idx['crawledAs'] ?? '',
            ];
        }, (int) Configuration::get('ZEYVRO_CONN_CACHE_TTL_INSPECT') ?: 86400);
    }

    /* =========================================================================
     * "COVERAGE" AGREGADO — lote de URLs
     * ======================================================================= */

    /**
     * Inspecciona un lote de URLs y tabula por coverageState/verdict, a modo
     * de aproximacion del informe "Cobertura del indice" (sin API publica).
     *
     * @param string[] $urls
     *
     * @return array ['total','requested','by_verdict','by_coverage_state','problems','items']
     */
    public function getCoverageSummary(array $urls): array
    {
        $urls = array_slice(array_values(array_unique($urls)), 0, self::MAX_BATCH);

        $items = [];
        foreach ($urls as $url) {
            $result = $this->inspectUrl($url);
            if ($result !== false) {
                $items[] = $result;
            }
        }

        $byVerdict = [];
        $byCoverageState = [];
        $problems = [];

        foreach ($items as $item) {
            $byVerdict[$item['verdict']] = ($byVerdict[$item['verdict']] ?? 0) + 1;
            $state = $item['coverageState'] ?: 'Unknown';
            $byCoverageState[$state] = ($byCoverageState[$state] ?? 0) + 1;
            if ($item['verdict'] !== 'PASS') {
                $problems[] = $item;
            }
        }

        return [
            'total' => count($items),
            'requested' => count($urls),
            'by_verdict' => $byVerdict,
            'by_coverage_state' => $byCoverageState,
            'problems' => $problems,
            'items' => $items,
        ];
    }

    /* =========================================================================
     * HTTP HELPERS
     * ======================================================================= */

    private function apiPost(string $url, array $body): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->token,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        return $response ? json_decode($response, true) : null;
    }
}
