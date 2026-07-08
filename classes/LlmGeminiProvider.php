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
 * Google Gemini — generateContent API via curl directo.
 */
class LlmGeminiProvider implements LlmProviderInterface
{
    public const API_BASE = 'https://generativelanguage.googleapis.com/v1beta/models/';
    public const DEFAULT_MODEL = 'gemini-2.5-flash';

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
            $this->lastError = 'No Gemini API key configured.';

            return false;
        }

        $model = $context['model'] ?? self::DEFAULT_MODEL;
        $body = [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'maxOutputTokens' => (int) ($context['max_tokens'] ?? 4096),
            ],
        ];
        if (!empty($context['system'])) {
            $body['systemInstruction'] = ['parts' => [['text' => $context['system']]]];
        }

        $url = self::API_BASE . $model . ':generateContent?key=' . urlencode($this->apiKey);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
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
            $this->lastError = 'Gemini API error: ' . ($data['error']['message'] ?? ('HTTP ' . $code));

            return false;
        }

        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';

        if ($text === '') {
            $reason = $data['candidates'][0]['finishReason'] ?? 'unknown';
            $this->lastError = 'Gemini API: empty response (finishReason: ' . $reason . ').';

            return false;
        }

        return $text;
    }
}
