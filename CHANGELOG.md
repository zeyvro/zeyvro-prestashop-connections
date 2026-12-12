# Changelog — zeyvro_connections

All notable changes are documented here.
Format: [Keep a Changelog](https://keepachangelog.com/en/1.0.0/) · [Semantic Versioning](https://semver.org/)

---

## 1.2.10 — 2026-12-12

### Cambiado (ES)
- **Aviso de instalación con el dominio.** Al instalar o actualizar, el módulo avisa a zeyvro.com con el dominio de la tienda, la versión del módulo y las de PrestaShop y PHP. Sin correo ni nombre de tienda. El texto de la configuración lo explica. La casilla de novedades por correo (con doble opt-in) sigue igual.
- Corregido: al actualizar desde versiones anteriores con el OPcache activo, la pantalla del módulo podía dar error 500 (clase ZeyvroPhoneHome no encontrada). El controlador carga la clase él mismo.
- `upgrade/upgrade-1.2.10.php` solo manda el aviso; no migra nada.

### Changed (EN)
- **Install notice with the domain.** On install or update, the module tells zeyvro.com the shop domain, the module version and the PrestaShop and PHP versions. No email or shop name. The settings text explains it. The email news checkbox (double opt-in) is unchanged.
- Fixed: when updating from older versions with OPcache on, the module page could return error 500 (class ZeyvroPhoneHome not found). The controller loads the class itself.
- `upgrade/upgrade-1.2.10.php` only sends the notice; it migrates nothing.

## 1.2.8 - 2026-12-11

### Cambiado (ES)
- **Compatible con PrestaShop 9.2.1.** `ps_versions_compliancy` sube su máximo de 9.2.0 a 9.2.1 (en el PHP del módulo y en `config.xml`), para que PrestaShop 9.2.1 lo acepte. Probado en PrestaShop 9.2.1 con PHP 8.4.
- La función del módulo no cambia. `upgrade/upgrade-1.2.8.php` no migra nada.

### Changed (EN)
- **Compatible with PrestaShop 9.2.1.** `ps_versions_compliancy` raises its maximum from 9.2.0 to 9.2.1 (in the module PHP and in `config.xml`), so PrestaShop 9.2.1 accepts it. Tested on PrestaShop 9.2.1 with PHP 8.4.
- The module's behaviour does not change. `upgrade/upgrade-1.2.8.php` migrates nothing.

## 1.2.7 - 2026-12-11

### Cambiado (ES)
- **Aviso de instalación sin clave y con doble opt-in.** El aviso ya no firma con clave HMAC, así que funciona igual en el ZIP de GitHub y en el de zeyvro.com. Al marcar la casilla y guardar, zeyvro.com envía un correo para confirmar la suscripción y solo la guarda cuando se pulsa el enlace. Mensaje nuevo tras guardar: «Te hemos enviado un correo para confirmar la suscripción.»
- La función del módulo no cambia. `upgrade/upgrade-1.2.7.php` no migra nada.

### Changed (EN)
- **Install notice without key, with double opt-in.** The notice no longer signs with an HMAC key, so it works the same in the GitHub ZIP and the zeyvro.com ZIP. When the box is ticked and saved, zeyvro.com sends an email to confirm the subscription and only stores it once the link is clicked. New message after saving: "We have sent you an email to confirm the subscription."
- The module's behaviour does not change. `upgrade/upgrade-1.2.7.php` migrates nothing.

## 1.2.6 - 2026-12-11

### Añadido (ES)
- **Aviso de instalación con consentimiento (opt-in RGPD).** Bloque nuevo en la configuración del módulo: casilla «Avísame de nuevas versiones y novedades por correo» (sin marcar por defecto), campo de correo y enlace a la política de privacidad. Solo al marcarla y guardar, el módulo envía a zeyvro.com (POST firmado con HMAC-SHA256) el dominio, el nombre de la tienda, el correo, la versión del módulo y las versiones de PrestaShop y PHP. Recuerda que ya envió y no repite. Desmarcar y guardar retira el consentimiento y borra el registro en zeyvro.com. Sin la casilla marcada no se envía nada.
- La función del módulo no cambia. `upgrade/upgrade-1.2.6.php` no migra nada (ni BD, ni hooks, ni configuración).

### Added (EN)
- **Install notice with consent (GDPR opt-in).** New block in the module configuration: checkbox "Notify me by email about new versions and news" (unticked by default), email field and link to the privacy policy. Only when ticked and saved, the module sends to zeyvro.com (HMAC-SHA256 signed POST) the shop domain, shop name, email, module version and PrestaShop and PHP versions. It remembers it already sent and does not repeat. Unticking and saving withdraws consent and deletes the record on zeyvro.com. Nothing is sent while the box is unticked.
- The module's behaviour does not change. `upgrade/upgrade-1.2.6.php` migrates nothing (no DB, hooks or configuration).

## 1.2.5 - 2026-11-09

### Corregido (ES)
- `config.xml` anuncia ahora compatibilidad hasta PrestaShop 9.2.0 (decía 9.1.3 desde la 1.2.4, mientras `zeyvro_connections.php` ya declaraba 9.2.0): los dos coinciden.
- Upgrade 1.2.5 sin cambios de esquema ni de configuración. Invalida en OPcache solo los `.php` del módulo y limpia su caché. Idempotente.

## 1.2.4 - 2026-11-04

### Cambiado (ES)
- Compatibilidad declarada hasta PrestaShop 9.2.0 (antes 9.1.3): PS 9.2 rechazaba la instalación.
- Upgrade 1.2.4 sin cambios de esquema ni de configuración.

## 1.2.3 - 2026-11-03

### Corregido (ES)
- `PrestaShopLogger::addLog()` usa un tipo de objeto solo con letras: PS 8.0.x rechazaba el guion bajo y el registro fallaba.
- Upgrade 1.2.3 sin cambios de esquema ni de configuración.

## [1.2.2] — 2026-09-28

### Corregido (ES)
- **Seguridad: conexión con Google ligada a tu sesión.** El valor `state` que acompaña al retorno de Google se genera al azar para cada servicio (GSC y GA4), se guarda en la cookie del Back Office del empleado y se compara exacto (`hash_equals`). Si falta o no coincide, el retorno se rechaza y los tokens guardados no se tocan. Antes bastaba un `state` con la forma correcta, así que otra persona podía conectar su propia cuenta de Google a tu tienda.
- **Seguridad: el retorno de Google ya no revela la carpeta del Back Office.** Sin sesión de empleado, `/module/zeyvro_connections/oauth` responde 403 con un mensaje genérico, sin redirigir al Back Office.
- **Un fallo al renovar el token ya no desconecta GSC/GA4.** Sin red, con un error del servidor de Google o con una respuesta ilegible, los tokens se conservan y el fallo se anota en el log de PrestaShop. Solo se borran si Google responde `invalid_grant` (token revocado o caducado).
- **Client Secret vacío = se conserva el guardado**, como indica el campo. Antes daba el error «Client ID y Client Secret obligatorios».
- **Traducción al español** de los 10 mensajes del panel que salían en inglés (guardar, desconectar, conectado, probar clave).
- **Compatibilidad anunciada: PrestaShop 8.0.0 a 9.1.3**, la versión más alta probada (antes 9.99.99).
- `upgrade/upgrade-1.2.2.php`: sin cambios de esquema ni de configuración. Invalida en OPcache solo los `.php` del módulo y limpia su caché. Idempotente.
- Tras actualizar, si tenías abierta la página del módulo, recárgala antes de pulsar «Conectar»: el enlace viejo ya no vale.
- **PrestaShop 8.0.x: un fallo al renovar el token ya no rompe el panel.** El registro en el log de PrestaShop usaba un tipo de objeto con guion bajo, que PS 8.0.x rechaza con una excepción (error 500 en el panel y nada en el log). Ahora usa `ZeyvroConnections` en las 5 escrituras al log del módulo.

### Fixed (EN)
- **Security: the Google connection is bound to your session.** The `state` value sent back by Google is random per service (GSC and GA4), stored in the employee's Back Office cookie and compared exactly (`hash_equals`). If it is missing or does not match, the callback is rejected and the stored tokens are left untouched. Before, any `state` with the right shape was accepted, so someone else could connect their own Google account to your shop.
- **Security: the Google callback no longer reveals the Back Office folder.** Without an employee session, `/module/zeyvro_connections/oauth` answers 403 with a generic message and does not redirect to the Back Office.
- **A failed token refresh no longer disconnects GSC/GA4.** With no network, a Google server error or an unreadable answer, the tokens are kept and the failure is written to the PrestaShop log. They are only cleared when Google answers `invalid_grant` (token revoked or expired).
- **An empty Client Secret keeps the stored one**, as the field says. Before, it failed with "Client ID and Client Secret are required".
- **Spanish translation** of the 10 panel messages that were shown in English (save, disconnect, connected, test key).
- **Announced compatibility: PrestaShop 8.0.0 to 9.1.3**, the highest version tested (was 9.99.99).
- `upgrade/upgrade-1.2.2.php`: no schema or configuration change. It invalidates only the module's own `.php` files in OPcache and clears its cache. Idempotent.
- After upgrading, if the module page was open, reload it before clicking "Connect": the old link is no longer valid.
- **PrestaShop 8.0.x: a failed token refresh no longer breaks the panel.** The PrestaShop log entry used an object type with an underscore, which PS 8.0.x rejects with an exception (error 500 on the panel and nothing in the log). It now uses `ZeyvroConnections` in the module's 5 log writes.

## [1.2.1] — 2026-09-12

### Corregido (ES)
- **Aviso falso al actualizar desde el BO en PrestaShop 9.1.** Al subir el ZIP de una versión nueva, PS 9.1 puede responder «No se han hecho actualizaciones… El módulo zeyvro_connections no se puede actualizar ahora mismo» aunque la actualización sí se haya hecho (base de datos y código en la versión nueva). Causa: el auto-upgrade del módulo (`runAutoUpgrade()`, en el constructor) ejecutaba los `upgrade/*.php` dentro de la misma petición en la que PS 9.1 los vuelve a ejecutar; el core los ve ya cargados, los marca como duplicados (`classes/module/Module.php`, `runUpgradeModule()`) y devuelve error.
- `runAutoUpgrade()` ya no hace nada en las peticiones de gestión de módulos del BO (rutas `/improve/modules/…`: subir el ZIP, «Actualizar»), donde PrestaShop ejecuta él mismo los scripts. En el resto de páginas del BO sigue funcionando igual: PS 9.0.0 no aplica los scripts al subir el ZIP y es el auto-upgrade el que lo cubre.
- `upgrade/upgrade-1.2.1.php`: sin cambios de esquema. Invalida en OPcache solo los ficheros `.php` del módulo (nunca la caché de toda la tienda) y limpia la caché del módulo. Idempotente.
- **Al actualizar a esta versión desde una anterior**, PrestaShop 9.1 todavía puede mostrar ese aviso: en esa subida el servidor ejecuta aún el código de la versión que tenías instalada. **La actualización se ha realizado.** Desde la 1.2.1, las siguientes actualizaciones ya no lo muestran.

### Fixed (EN)
- **False warning when upgrading from the Back Office on PrestaShop 9.1.** When uploading the ZIP of a new version, PS 9.1 may answer "No update has been applied… Module zeyvro_connections cannot be updated this time" even though the upgrade has been applied (database and code on the new version). Cause: the module's auto-upgrade (`runAutoUpgrade()`, in the constructor) ran the `upgrade/*.php` scripts inside the same request in which PS 9.1 runs them again; the core finds them already loaded, flags them as duplicates (`classes/module/Module.php`, `runUpgradeModule()`) and returns an error.
- `runAutoUpgrade()` now does nothing on Back Office module-management requests (`/improve/modules/…` routes: ZIP upload, "Upgrade"), where PrestaShop runs the scripts itself. It keeps working on every other Back Office page: PS 9.0.0 does not apply the scripts when the ZIP is uploaded and the auto-upgrade covers that.
- `upgrade/upgrade-1.2.1.php`: no schema change. It invalidates only the module's own `.php` files in OPcache (never the whole shop's cache) and clears the module cache. Idempotent.
- **When upgrading to this version from an older one**, PrestaShop 9.1 may still show that warning: during that upload the server still runs the code of the version you had installed. **The upgrade has been applied.** From 1.2.1 on, later upgrades no longer show it.

## [1.2.0] — 2026-07-08

Base de la familia Search Intelligence (FARO, Monitor de Rendimiento SEO, Auditor
AI-readiness). Se construye primero, sola, antes de tocar ningún módulo hijo.

### Added

- **`classes/ZeyvroGSCIndex.php`** — cliente de la URL Inspection API de Google
  Search Console (`urlInspection.index:inspect`). Google no expone una "Index
  Coverage API" pública (el informe "Cobertura del índice" de la UI de GSC no
  tiene endpoint propio); esta clase inspecciona una URL o un lote de URLs y
  tabula por `verdict`/`coverageState` como aproximación de "cobertura". Reutiliza
  el token `gsc` existente (`webmasters.readonly`) — **no hizo falta ampliar
  scope ni reconectar** clientes ya conectados.
- **`classes/ZeyvroCache.php`** — caché genérica en BD con TTL (patrón
  `get`/`set`/`delete`/`flush`/`cleanup`/`remember`, tabla propia
  `zeyvro_connections_cache`, TTL configurable vía `ZEYVRO_CONN_CACHE_TTL`).
  Aplicada a `ZeyvroGSC::getSearchAnalytics`, `ZeyvroGSCIndex::inspectUrl` y
  `ZeyvroGA4::runReport` (ninguna de las tres cacheaba nada hasta ahora).
- **`LlmProviderInterface`** + `LlmGeminiProvider` / `LlmOpenAiProvider` /
  `LlmClaudeProvider` — interfaz unificada `complete(prompt, context)` sobre
  las claves IA ya guardadas, mismo estilo curl directo (sin SDK/Composer) que
  el resto del módulo. Expuesta vía **`ZeyvroConnections::getLlmClient($provider)`**,
  método nuevo — `getAI($provider)` (solo lectura de clave) no se ha tocado.
- **`ZeyvroConnections::getGSCIndex()`** — nuevo método del contrato público,
  mismo patrón que `getGSC()`/`getGA4()`.
- **`_shared/zvTabSwitcher.js`** — helper de pestañas compartido (patrón `zcTab`
  de `zeyvro_checkout`, genérico y auto-descubierto por convención de ID en vez
  de un array de claves fijo). Copiado verbatim a `views/js/zvTabSwitcher.js`
  de este módulo; documentado en `CLAUDE.md` cómo deben copiarlo los módulos hijos.
- `upgrade/upgrade-1.2.0.php` — crea la tabla de caché para instalaciones ya
  existentes (idempotente).

### Changed

- Nada de lo existente cambia de comportamiento: OAuth, uninstall preservativo
  (tokens y claves IA sobreviven) y `getAI()`/`getGSC()`/`getGA4()` intactos.
  La caché nueva es datos transitorios (sí se limpia en `uninstall()`, a
  diferencia de tokens/claves).

## [1.1.7] — 2026-07-06

### Changed

- `classes/ZeyvroModuleTrait.php`: canon reformateado al estándar oficial PS (llaves, `zvTabIdFromClassName`), sha256 `f51419f3441b7d17e233ba6d8873bfbb32f3a847909d3f748035586077be7d61` (antes `1c0a27c2...`, formato `if/endif`). Validado 9/9 VERDE en el Validator oficial para el módulo hermano `zeyvro_producttabs` (run 3744711).
- `.php-cs-fixer.dist.php`: config simplificada a la clase oficial `PrestaShop\CodingStandards\CsFixer\Config` con un único override (`blank_line_after_opening_tag => false`); ya no excluye el trait del Finder (el canon nuevo ya está en formato oficial, cs-fixer no lo re-modifica).
- Sin cambios de comportamiento ni de base de datos. Pendiente de que el Validator oficial confirme 9/9 antes de publicar esta versión.

## [1.1.6] — 2026-07-04

### Changed

- **Tanda Trait Fase B4 — fuente única del trait:** `use ZeyvroConnectionsTrait;` → `use ZeyvroModuleTrait;` en `zeyvro_connections.php`; `classes/ZeyvroModuleTrait.php` reemplazado por copia VERBATIM del canon `_shared/ZeyvroModuleTrait.php` (sha256 `1c0a27c234f7e82f012f83fc8a98d62f0189626e17df87c181ee35ba12a59119`). El nombre exclusivo `ZeyvroConnectionsTrait` (adoptado para evitar colisión con otros módulos Zeyvro coinstalados, Fase A) queda superseded por el canon unificado — ahora TODOS los módulos Zeyvro cargan exactamente la misma copia, cerrando el riesgo de version-skew del guard `trait_exists` de raíz. 0 referencias restantes a `ZeyvroConnectionsTrait` en código (verificado por grep en todo el módulo y en `modulos-prestashop/`). Sin cambio de comportamiento observable.

### Fixed

- `translations/es.php`: las 2 claves del banner genérico (`zeyvro_connections_212648795e...`/`...e1a02855...`) tenían el segmento fijo mal formado (`<{zeyvro_connections}zeyvro_connections>` en vez de `<{zeyvro_connections}prestashop>`) y el hash sin el prefijo `zeyvro_connections_` — nunca habrían casado en runtime pese a existir. Corregidas al formato canónico.

## [1.1.5] — 2026-07-02

### Fixed

- Added `CURLOPT_CONNECTTIMEOUT => 5` to every `curl_setopt_array` call that was missing it:
  `ZeyvroGA4::apiGet`, `ZeyvroGA4::apiPost`, `ZeyvroGSC::apiGet`, `ZeyvroGSC::apiPost`,
  `ZeyvroOAuth::revokeTokens`, `ZeyvroOAuth::postToGoogle`,
  `AdminZeyvroConnectionsController::zvTestGemini/zvTestOpenAI/zvTestClaude`.
  Without this, a slow or unreachable Google/AI endpoint could block a PHP-FPM worker for up
  to ~120 s (kernel TCP connect timeout), exhausting the ondemand pool (max_children=10) and
  making the staging store unresponsive. Root cause of the 2026-07-02 incidents.

- Removed `opcache_reset()` and `PrestaShopAutoload::generateIndex()` from `clearAllCaches()`
  in `ZeyvroModuleTrait`. These operations invalidate or rebuild shared server state and are too
  heavy for the install/upgrade cycle. `clearAllCaches()` now only calls `clearSmartyCache` +
  `Media::clearCache`.

### Build

- `build-module-zip.py`: wired `verify-module-build.py` gate (checks 1-37) after testzip.
  ROJO → ZIP deleted + exit(1). Gate call matches the pattern used in `zeyvro_insights`.

---

## [1.1.4] — 2026-07-02

### Fixed

- Corrected translation key format in `es.php` / `en.php` to match the PrestaShop 8 standard
  used by all Zeyvro modules (e.g. `zeyvro_n8nconnector`). Keys now follow the pattern
  `<{zeyvro_connections}prestashop>SOURCE_MD5` where `SOURCE` is the template basename or
  `zeyvro_connections` for the main PHP file. Previously the theme slot contained the source
  name instead of `prestashop`, so PrestaShop never matched the keys and always fell back to
  English regardless of the BO language. All 55 panel/module strings now use the correct format.
  `adminzeyvroconnectionscontroller` and trait/ads entries are preserved in their PS8-native
  format. `php -l` passes on both files; 0 strings without translation.

---

## [1.1.3] — 2026-07-02

### Fixed

- Completed Spanish translations: added the 6 strings that were left in English in v1.1.2
  (`Checking…`, `Key is valid`, `Unknown error`, `Network error`, `URL copied to clipboard`,
  and the module description). `es.php` now covers all 55 translatable strings with 0 fallbacks.

---

## [1.1.2] — 2026-07-02

### Fixed

- Regenerated `es.php` and `en.php` with correct md5 keys computed from the actual template
  strings. Previously some keys were stale (md5 mismatch) so the BO in Spanish fell back to
  English for all panel strings. Updated Spanish translations to match the canonical dictionary.
  Added missing JS strings (`Checking…`, `Key is valid`, `Unknown error`, `Network error`,
  `URL copied to clipboard`).

---

## [1.1.1] — 2026-07-02

### Fixed

- Dashboard card "Your Google numbers" now renders **only on the AdminDashboard** page.
  Added `instanceof AdminDashboardController` guard as the first check in `hookDisplayDashboardTop()`;
  previously the card was shown on every BO page (Modules, Performance, etc.).

---

## [1.1.0] — 2026-07-01

### Changed

- Promo ads panel now loads dynamically from `https://zeyvro.com/promo/modules.json`
  with a 12h global cache in `Configuration` (keys `ZEYVRO_PROMO_FEED_CACHE` / `_TS`).
  Falls back to a generic brand banner (no prices) when the feed is unavailable.
- Current module auto-excluded from promo cards (field `module` in feed).
- New build flag `PROMO_REMOTE_ENABLED = true` (set to `false` in Addons/-nolic builds
  to disable all remote calls from the ads panel).
- Hardcoded card prices removed; prices now live exclusively in the remote feed.
- **i18n**: promo banner and cards are now bilingual (ES/EN) based on the BO employee's
  language. Generic banner text uses `$this->l()` with ES + EN catalogs. Feed card fields
  (`name`, `desc`, `price`, `url`) support `{es, en}` maps via new `zvLocalize()` helper.
  New `zvGetEmployeeIso()` reads `context->employee->id_lang`, fallback to `context->language`,
  fallback `'es'`.

---

## [1.0.0] — 2026-06-30

### Added

- OAuth2 Google (BYO model B): client_id/secret from customer's Google Cloud project
- Connect / disconnect Google Search Console (scope: `webmasters.readonly`)
- Connect / disconnect Google Analytics GA4 (scope: `analytics.readonly`)
- Auto-refresh of access tokens via refresh_token (no manual re-auth)
- State anti-CSRF cookie for OAuth flow
- Site selector for GSC verified properties
- Property selector for GA4 account summaries
- AI key storage: Gemini, OpenAI, Claude — with minimal "Test" validation (models list, no generation)
- BO dashboard card "Tus números de Google" — GSC clicks + impressions 28d, top 5 queries, GA4 sessions (hook `displayDashboardTop`)
- Health panel: ✅/❌ status for each service + AI key configuration status
- Public contract: `ZeyvroConnections::getGSC()`, `::getGA4()`, `::getAI($provider)` static methods
- `AdminZeyvroConnections` BO controller under `AdminZeyvroParent` (Zeyvro menu)
- Front controller `Zeyvro_connectionsOauthModuleFrontController` — bypasses maintenance mode for OAuth callback
- PRESERVATIVE uninstall (tokens and keys survive uninstall/reset)
- Auto-upgrade §7.1 pattern (reads version from `config.xml`, not `$this->version`)
- `ZeyvroConnectionsTrait` integration (ensureTabs, clearAllCaches, auto-repair hook, renderZeyvroAds) — nombre único por módulo para evitar version-skew con otros módulos Zeyvro coinstalados
- Translations: ES + EN
- PrestaShop 8.0 – 9.99.99 compatibility
- MIT license
