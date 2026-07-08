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

require_once dirname(__FILE__) . '/LlmProviderInterface.php';

/**
 * Claude (Anthropic) — Messages API via curl directo.
 */
class LlmClaudeProvider implements LlmProviderInterface
{
    public const API_URL = 'https://api.anthropic.com/v1/messages';
    public const API_VERSION = '2023-06-01';
    public const DEFAULT_MODEL = 'claude-opus-4-8';

    private $apiKey;
    private $lastError;

    public function __construct(string $apiKey)
    {
        $this->apiKey = $apiKey;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function complete(string $prompt, array $context = [])
    {
        if (!$this->isConfigured()) {
            $this->lastError = 'No Claude API key configured.';

            return false;
        }

        $body = [
            'model' => $context['model'] ?? self::DEFAULT_MODEL,
            'max_tokens' => (int) ($context['max_tokens'] ?? 4096),
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ];
        if (!empty($context['system'])) {
            $body['system'] = $context['system'];
        }

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'x-api-key: ' . $this->apiKey,
                'anthropic-version: ' . self::API_VERSION,
                'content-type: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $response = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = $response ? json_decode($response, true) : null;

        if ($code !== 200 || !$data) {
            $this->lastError = 'Claude API error: ' . ($data['error']['message'] ?? ('HTTP ' . $code));

            return false;
        }

        if (($data['stop_reason'] ?? '') === 'refusal') {
            $this->lastError = 'Claude declined the request (refusal).';

            return false;
        }

        $text = '';
        foreach ($data['content'] ?? [] as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= $block['text'];
            }
        }

        if ($text === '') {
            $this->lastError = 'Claude API: empty response.';

            return false;
        }

        return $text;
    }
}
