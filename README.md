# Zeyvro Connections

![Version](https://img.shields.io/badge/version-1.2.0-6C63FF)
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

---

<!-- ZV-FICHA-MEDIDA:INI -->
## Ficha técnica — ✅ MEDIDA DEL CÓDIGO 2026-09-03

> Todo lo de esta sección sale de leer el código de la versión **1.2.0** en disco.
> Fichero principal: `zeyvro_connections.php`.

### Qué hace (respaldado por el código)

- Centraliza credenciales de Google (Search Console + GA4) y claves de IA para que otros modulos Zeyvro las consuman.
- Implementa el flujo OAuth de Google contra un controlador front propio (`controllers/front/oauth.php`).
- Define un contrato de proveedor IA (`LlmProviderInterface`) con tres implementaciones: Gemini, OpenAI y Claude.
- Cachea respuestas en su tabla propia `zeyvro_connections_cache`, con dos TTL distintos (`CACHE_TTL` y `CACHE_TTL_INSPECT`).
- Solo engancha un hook de front-office: `displayDashboardTop`. Todo lo demas vive en su tab de backoffice.

### Hooks

| Hook registrado | Método que lo implementa |
|---|---|
| `displayDashboardTop` | `hookDisplayDashboardTop()` |

### Ajustes de configuración (nombre exacto de la clave)

| Clave `Configuration::` | Para qué |
|---|---|
| `ZEYVRO_CONN_OAUTH_CLIENT_ID` | Client ID de Google Cloud (modelo BYO: lo trae el cliente) |
| `ZEYVRO_CONN_OAUTH_CLIENT_SECRET` | Client Secret de Google Cloud |
| `ZEYVRO_CONN_OAUTH_CALLBACK_URL` | URL de callback del flujo OAuth |
| `ZEYVRO_CONN_GSC_SITE_URL` | propiedad de Search Console a consultar |
| `ZEYVRO_CONN_GA4_PROPERTY_ID` | ID de propiedad GA4 |
| `ZEYVRO_CONN_AI_GEMINI_KEY` | clave de API de Gemini |
| `ZEYVRO_CONN_AI_OPENAI_KEY` | clave de API de OpenAI |
| `ZEYVRO_CONN_AI_CLAUDE_KEY` | clave de API de Claude |
| `ZEYVRO_CONN_CACHE_TTL` | TTL general de la cache |
| `ZEYVRO_CONN_CACHE_TTL_INSPECT` | TTL especifico de la cache de inspeccion de URLs |
| `ZEYVRO_CONN_ADMIN_DIR` | carpeta del admin, para construir la URL de callback |
| `ZEYVROCONNECTIONS_VERSION` | version instalada |
| `ZEYVRO_PROMO_FEED_CACHE` | cache del feed de cards promocionales Zeyvro (la pone el trait compartido) |
| `ZEYVRO_PROMO_FEED_TS` | timestamp de ese cache (trait compartido) |

### Tablas de base de datos

- `zeyvro_connections_cache` - cache de respuestas de las APIs

### Compatibilidad, licencia y motor de licencia

| Dato | Valor medido |
|---|---|
| `ps_versions_compliancy` | `'min' => '8.0.0', 'max' => '9.99.99'` |
| Licencia | MIT, fichero `LICENSE` presente |
| `ZV_LICENSE_TYPE` | `'free'` |
| `LICENSE_ENABLED` | no declarada |
| Motor de licencia LemonSqueezy | **No** |
| `ZeyvroModuleTrait` | `use ZeyvroModuleTrait` - aporta menu padre Zeyvro, tab hijo, auto-reparacion de tabs y cards promocionales |
| Tab en el menú Zeyvro | `AdminZeyvroConnections` - tab 'Connections' en el menu Zeyvro |
| `ZV_ADS_VARIANT` | `free` |

### Estructura relevante

- `classes/ZeyvroOAuth.php` - flujo OAuth de Google
- `classes/ZeyvroGSC.php`, `classes/ZeyvroGSCIndex.php`, `classes/ZeyvroGA4.php` - clientes de las APIs
- `classes/LlmProviderInterface.php` + `LlmGeminiProvider` / `LlmOpenAiProvider` / `LlmClaudeProvider` - proveedores IA intercambiables
- `classes/ZeyvroCache.php` - capa de cache sobre `zeyvro_connections_cache`
- `controllers/front/oauth.php` - receptor del callback OAuth
- `views/templates/admin/` - `panel_oauth.tpl`, `panel_dashboard.tpl`, `panel_health.tpl`, `settings.tpl`

### Afirmaciones que el código SÍ respalda

> Lista de contraste para auditar contenido de marketing. Si una afirmación no está aquí, el código no la respalda.

- Modelo BYO: el cliente aporta su propio Client ID y Secret de Google Cloud (las claves se guardan en `Configuration::`, no vienen embebidas).
- Soporta las 3 APIs de IA declaradas: Gemini, OpenAI y Claude, cada una con su clase.
- Integra Search Console y GA4 (clases `ZeyvroGSC`, `ZeyvroGSCIndex`, `ZeyvroGA4`).
- Tiene cache propia con TTL configurable y tabla dedicada.
- Es la base de la familia Search Intelligence: `zeyvro_insights` lee sus claves `ZEYVRO_CONN_GSC_SITE_URL` y `ZEYVRO_CONN_GA4_PROPERTY_ID`.
- Sin motor de licencia (`ZV_LICENSE_TYPE='free'`).

### No deducible del código

- Cuotas o limites de las APIs de Google: no hay control de rate limit en el codigo.
- **Que `zeyvro_faro` reutilice este hub: no lo hace.** `faro` declara su propio juego paralelo `ZEYVRO_FARO_OAUTH_*` / `ZEYVRO_FARO_AI_*` y su propia tabla `zeyvro_faro_cache`.
<!-- ZV-FICHA-MEDIDA:FIN -->

<!-- zeyvro-links-2026-12 -->
## Made by Zeyvro

- Module page, screenshots and documentation: [https://zeyvro.com/en/modules/connections/](https://zeyvro.com/en/modules/connections/) · Español: [https://zeyvro.com/modulos/connections/](https://zeyvro.com/modulos/connections/)
- PrestaShop fixes, audits and paid modules (SEO Redirect 301, Merchandiser, Smart Search): [zeyvro.com](https://zeyvro.com/)
- Who builds and supports this module: [Alex, Zeyvro](https://zeyvro.com/en/about-alex/) · Support: hola@zeyvro.com
