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

class ZeyvroGA4
{
    public const API_BASE = 'https://analyticsdata.googleapis.com/v1beta/properties/';
    public const ADMIN_API_BASE = 'https://analyticsadmin.googleapis.com/v1beta/accountSummaries';

    private $propertyId;
    private $token;
    private $lastError;

    public function __construct()
    {
        $this->propertyId = (string) Configuration::get('ZEYVRO_CONN_GA4_PROPERTY_ID');
    }

    /* =========================================================================
     * CONEXION
     * ======================================================================= */

    private function connect(): bool
    {
        if ($this->token) {
            return true;
        }
        $token = ZeyvroOAuth::getValidToken('ga4');
        if (!$token) {
            $this->lastError = 'GA4 not connected. Configure in Zeyvro > Connections.';

            return false;
        }
        $this->token = $token;

        return true;
    }

    public function isConnected(): bool
    {
        return ZeyvroOAuth::isConnected('ga4');
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /* =========================================================================
     * LISTAR PROPIEDADES GA4
     * ======================================================================= */

    public function getProperties(): array
    {
        if (!$this->connect()) {
            return [];
        }
        $response = $this->apiGet(self::ADMIN_API_BASE . '?pageSize=200');
        if (!$response) {
            return [];
        }
        $props = [];
        foreach ($response['accountSummaries'] ?? [] as $account) {
            foreach ($account['propertySummaries'] ?? [] as $property) {
                $id = str_replace('properties/', '', $property['property']);
                $props[] = [
                    'id' => $id,
                    'name' => $property['displayName'] ?? $id,
                    'account' => $account['displayName'] ?? '',
                ];
            }
        }

        return $props;
    }

    /* =========================================================================
     * RUN REPORT — metodo principal
     * ======================================================================= */

    /**
     * Ejecuta un reporte GA4.
     *
     * @param array $dimensions [['name' => 'date'], ...]
     * @param array $metrics [['name' => 'sessions'], ...]
     * @param string $startDate 'YYYY-MM-DD' o 'NdaysAgo'
     * @param string $endDate 'YYYY-MM-DD' o 'yesterday'
     * @param array $filters filtros GA4 (dimensionFilter)
     * @param int $limit
     * @param array $orderBys
     *
     * @return array|false
     */
    public function runReport(
        array $dimensions,
        array $metrics,
        string $startDate,
        string $endDate,
        array $filters = [],
        int $limit = 100,
        array $orderBys = [],
    ) {
        if (!$this->connect()) {
            return false;
        }

        $cacheKey = 'ga4_report_' . md5(serialize([
            $this->propertyId, $dimensions, $metrics, $startDate, $endDate, $filters, $limit, $orderBys,
        ]));

        return ZeyvroCache::remember($cacheKey, function () use ($dimensions, $metrics, $startDate, $endDate, $filters, $limit, $orderBys) {
            $body = [
                'dateRanges' => [['startDate' => $startDate, 'endDate' => $endDate]],
                'dimensions' => $dimensions,
                'metrics' => $metrics,
                'limit' => $limit,
            ];
            if (!empty($filters)) {
                $body['dimensionFilter'] = $filters;
            }
            if (!empty($orderBys)) {
                $body['orderBys'] = $orderBys;
            }

            $url = self::API_BASE . $this->propertyId . ':runReport';
            $response = $this->apiPost($url, $body);

            if (!$response || isset($response['error'])) {
                $this->lastError = 'GA4 API error: ' . ($response['error']['message'] ?? 'Unknown');

                return false;
            }

            $dimHeaders = array_column($dimensions, 'name');
            $metricHeaders = array_column($metrics, 'name');
            $result = [];

            foreach ($response['rows'] ?? [] as $row) {
                $entry = [];
                foreach ($row['dimensionValues'] ?? [] as $i => $dv) {
                    $entry[$dimHeaders[$i] ?? 'dim' . $i] = $dv['value'] ?? '';
                }
                foreach ($row['metricValues'] ?? [] as $i => $mv) {
                    $val = $mv['value'] ?? 0;
                    $key = $metricHeaders[$i] ?? 'metric' . $i;
                    $entry[$key] = is_numeric($val)
                        ? (strpos((string) $val, '.') !== false ? round((float) $val, 4) : (int) $val)
                        : $val;
                }
                $result[] = $entry;
            }

            return $result;
        });
    }

    public function getTopPages(string $start, string $end, int $limit = 200, string $pathContains = '')
    {
        $filters = $pathContains
            ? ['filter' => ['fieldName' => 'pagePath', 'stringFilter' => ['matchType' => 'CONTAINS', 'value' => $pathContains]]]
            : [];

        return $this->runReport(
            [['name' => 'pagePath'], ['name' => 'pageTitle']],
            [['name' => 'sessions'], ['name' => 'activeUsers'], ['name' => 'screenPageViews']],
            $start, $end, $filters, $limit,
            [['metric' => ['metricName' => 'sessions'], 'desc' => true]]
        );
    }

    public function getSessionsByPagePath(string $start, string $end, int $limit = 500): array
    {
        $rows = $this->runReport(
            [['name' => 'pagePath']],
            [['name' => 'sessions']],
            $start, $end, [], $limit,
            [['metric' => ['metricName' => 'sessions'], 'desc' => true]]
        );
        if (!$rows) {
            return [];
        }
        $result = [];
        foreach ($rows as $row) {
            $result[$row['pagePath'] ?? ''] = (int) ($row['sessions'] ?? 0);
        }

        return $result;
    }

    /**
     * Rango de fechas estandar para GA4 ('NdaysAgo' / 'yesterday').
     */
    public static function dateRange(int $days): array
    {
        return ['start' => $days . 'daysAgo', 'end' => 'yesterday'];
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
            ],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        return $response ? json_decode($response, true) : null;
    }
}
