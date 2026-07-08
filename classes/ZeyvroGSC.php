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

class ZeyvroGSC
{
    public const API_BASE = 'https://www.googleapis.com/webmasters/v3/sites/';
    public const API_SITES = 'https://www.googleapis.com/webmasters/v3/sites';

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
     * LISTAR SITIOS VERIFICADOS
     * ======================================================================= */

    public function getVerifiedSites(): array
    {
        if (!$this->connect()) {
            return [];
        }
        $response = $this->apiGet(self::API_SITES);
        if (!$response || isset($response['error'])) {
            return [];
        }
        $sites = [];
        foreach ($response['siteEntry'] ?? [] as $entry) {
            $sites[] = $entry['siteUrl'];
        }

        return $sites;
    }

    /* =========================================================================
     * SEARCH ANALYTICS
     * ======================================================================= */

    /**
     * Ejecuta una query de Search Analytics.
     *
     * @param string $startDate 'YYYY-MM-DD'
     * @param string $endDate 'YYYY-MM-DD'
     * @param array $dimensions ['query','page','date','country','device']
     * @param int $rowLimit
     * @param array $filters [['dimension'=>'page','operator'=>'contains','expression'=>'/path/']]
     *
     * @return array|false
     */
    public function getSearchAnalytics(
        string $startDate,
        string $endDate,
        array $dimensions = ['query'],
        int $rowLimit = 500,
        array $filters = [],
    ) {
        if (!$this->connect()) {
            return false;
        }

        $cacheKey = 'gsc_search_' . md5(serialize([
            $this->siteUrl, $startDate, $endDate, $dimensions, $rowLimit, $filters,
        ]));

        return ZeyvroCache::remember($cacheKey, function () use ($startDate, $endDate, $dimensions, $rowLimit, $filters) {
            $body = [
                'startDate' => $startDate,
                'endDate' => $endDate,
                'dimensions' => $dimensions,
                'rowLimit' => $rowLimit,
                'startRow' => 0,
            ];

            if (!empty($filters)) {
                $body['dimensionFilterGroups'] = [[
                    'groupType' => 'and',
                    'filters' => array_map(function ($f) {
                        return [
                            'dimension' => $f['dimension'],
                            'operator' => $f['operator'],
                            'expression' => $f['expression'],
                        ];
                    }, $filters),
                ]];
            }

            $url = self::API_BASE . urlencode($this->siteUrl) . '/searchAnalytics/query';
            $response = $this->apiPost($url, $body);

            if (!$response || isset($response['error'])) {
                $this->lastError = 'GSC API error: ' . ($response['error']['message'] ?? 'Unknown');

                return false;
            }

            $result = [];
            foreach ($response['rows'] ?? [] as $row) {
                $entry = [
                    'keys' => $row['keys'],
                    'clicks' => (int) $row['clicks'],
                    'impressions' => (int) $row['impressions'],
                    'ctr' => round((float) $row['ctr'] * 100, 2),
                    'position' => round((float) $row['position'], 1),
                ];
                foreach ($dimensions as $i => $dim) {
                    $entry[$dim] = $row['keys'][$i] ?? '';
                }
                $result[] = $entry;
            }

            return $result;
        });
    }

    public function getTopKeywords(string $start, string $end, int $limit = 100, array $urlFilter = [])
    {
        $filters = [];
        if (!empty($urlFilter['contains'])) {
            $filters[] = ['dimension' => 'page', 'operator' => 'contains', 'expression' => $urlFilter['contains']];
        }
        $data = $this->getSearchAnalytics($start, $end, ['query'], $limit, $filters);
        if ($data === false) {
            return false;
        }
        usort($data, function ($a, $b) { return $b['clicks'] <=> $a['clicks']; });

        return array_slice($data, 0, $limit);
    }

    /**
     * Rango de fechas estandar para GSC (offset de 3 dias por latencia de datos).
     */
    public static function dateRange(int $days, int $offset = 0): array
    {
        $endTs = strtotime('-' . (3 + $offset) . ' days');
        $startTs = strtotime('-' . ($days + 3 + $offset) . ' days');

        return ['start' => date('Y-m-d', $startTs), 'end' => date('Y-m-d', $endTs)];
    }

    /* =========================================================================
     * HTTP HELPERS
     * ======================================================================= */

    private function apiGet(string $url): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->token,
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
