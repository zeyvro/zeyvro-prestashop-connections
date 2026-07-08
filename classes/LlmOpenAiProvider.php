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
 * OpenAI — Chat Completions API via curl directo.
 */
class LlmOpenAiProvider implements LlmProviderInterface
{
    public const API_URL = 'https://api.openai.com/v1/chat/completions';
    public const DEFAULT_MODEL = 'gpt-4o-mini';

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
            $this->lastError = 'No OpenAI API key configured.';

            return false;
        }

        $messages = [];
        if (!empty($context['system'])) {
            $messages[] = ['role' => 'system', 'content' => $context['system']];
        }
        $messages[] = ['role' => 'user', 'content' => $prompt];

        $body = [
            'model' => $context['model'] ?? self::DEFAULT_MODEL,
            'messages' => $messages,
            'max_tokens' => (int) ($context['max_tokens'] ?? 4096),
        ];

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiKey,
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
            $this->lastError = 'OpenAI API error: ' . ($data['error']['message'] ?? ('HTTP ' . $code));

            return false;
        }

        $text = $data['choices'][0]['message']['content'] ?? '';

        if ($text === '') {
            $this->lastError = 'OpenAI API: empty response.';

            return false;
        }

        return $text;
    }
}
