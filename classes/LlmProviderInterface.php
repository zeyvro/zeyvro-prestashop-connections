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

/**
 * Contrato comun para los proveedores IA (Gemini/OpenAI/Claude).
 * Recibe un prompt + contexto opcional y devuelve texto de respuesta.
 */
interface LlmProviderInterface
{
    /**
     * @param string $prompt Instruccion/pregunta principal
     * @param array $context Opcional: ['system' => string, 'max_tokens' => int, 'model' => string]
     *
     * @return string|false Texto de respuesta, o false si error (ver getLastError())
     */
    public function complete(string $prompt, array $context = []);

    /**
     * True si hay clave configurada para este proveedor.
     */
    public function isConfigured(): bool;

    /**
     * Ultimo error legible tras un complete() fallido.
     */
    public function getLastError(): ?string;
}
