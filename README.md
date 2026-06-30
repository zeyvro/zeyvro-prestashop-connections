# Zeyvro Connections

![Version](https://img.shields.io/badge/version-1.0.0-6C63FF)
![PrestaShop](https://img.shields.io/badge/PrestaShop-8.0%2B-00D9A3)
![PHP](https://img.shields.io/badge/PHP-8.0--8.3-blue)
![License](https://img.shields.io/badge/license-MIT-green)

Hub de conexiones para el ecosistema Zeyvro: OAuth Google (GSC + GA4) y claves IA (Gemini, OpenAI, Claude) con contrato público para módulos de pago.

## Qué hace

- **Modelo B (BYO):** el cliente trae su propio Client ID + Secret de Google Cloud Console.
- Conecta Google Search Console y Google Analytics GA4 vía OAuth2 (flujo Web, access_type=offline).
- Guarda tokens en `ps_configuration` con auto-refresh transparente.
- Almacena claves de IA (Gemini / OpenAI / Claude) con botón de validación (llamada mínima, sin generar contenido).
- Tarjeta "Tus números de Google" en el escritorio del BO (hook `displayDashboardTop`): KPIs 28d + top 5 consultas GSC + sesiones GA4.
- **Contrato público:** `ZeyvroConnections::getGSC()`, `::getGA4()`, `::getAI($provider)` para módulos Zeyvro de pago.

## Requisitos

- PrestaShop 8.0+ / 9.x
- PHP 8.0 – 8.3
- cURL habilitado
- Cuenta Google Cloud Console con OAuth 2.0 configurado

## Instalación

1. Sube el ZIP desde Módulos > Subir un módulo.
2. Instala.
3. Ve a **Zeyvro > Connections**.
4. Introduce tu **Client ID** y **Client Secret** de Google Cloud.
5. Copia la **Callback URL** y añádela como URI de redirección autorizada en tu proyecto Google Cloud.
6. Pulsa "Conectar con Google (GSC)" y/o "Conectar con Google (GA4)".
7. Selecciona la propiedad activa de cada servicio.

## Desinstalación

El módulo es **PRESERVATIVO**: tokens y claves sobreviven al uninstall.  
Para una limpieza completa (manual) ver `sql/uninstall.sql`.

> Si vas a desinstalar definitivamente, **no es necesario** revocar tokens previamente — puedes hacerlo pulsando "Desconectar GSC" / "Desconectar GA4" antes de desinstalar.

## Contrato público (para desarrolladores de módulos Zeyvro)

```php
// Ejemplo de consumo desde un módulo de pago
if (Module::isInstalled('zeyvro_connections')) {
    require_once _PS_MODULE_DIR_ . 'zeyvro_connections/zeyvro_connections.php';

    $gsc = ZeyvroConnections::getGSC();  // ZeyvroGSC|null
    if ($gsc) {
        $range = ZeyvroGSC::dateRange(28);
        $data  = $gsc->getSearchAnalytics($range['start'], $range['end']);
    }

    $ga4 = ZeyvroConnections::getGA4();  // ZeyvroGA4|null
    if ($ga4) {
        $range = ZeyvroGA4::dateRange(28);
        $data  = $ga4->runReport([['name' => 'pagePath']], [['name' => 'sessions']], $range['start'], $range['end']);
    }

    $geminiKey = ZeyvroConnections::getAI('gemini');  // string
    $openaiKey = ZeyvroConnections::getAI('openai');  // string
    $claudeKey = ZeyvroConnections::getAI('claude');  // string
}
```

## Licencia

MIT — ver [LICENSE](LICENSE)

© 2026 [Zeyvro](https://zeyvro.com)
