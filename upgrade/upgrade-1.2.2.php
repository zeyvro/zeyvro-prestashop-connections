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
 * v1.2.2 — callback OAuth ligado a la sesion del empleado, refresco de token que no borra la conexion,
 * Client Secret vacio que conserva el guardado y traducciones del panel.
 *
 * Sin cambios de esquema ni de configuracion: tokens, claves de IA y credenciales se quedan como estan.
 * Invalida en OPcache solo los .php del propio modulo (como la 1.2.1), para que la siguiente peticion
 * sirva ya el callback nuevo. NUNCA opcache_reset(). Si no puede, lo anota en el log y la actualizacion sigue.
 *
 * Idempotente: re-ejecutarlo es inocuo.
 */
function upgrade_module_1_2_2($module)
{
    if (filter_var(ini_get('opcache.enable'), FILTER_VALIDATE_BOOLEAN)) {
        $ok = function_exists('opcache_invalidate');
        if ($ok) {
            try {
                $files = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator(_PS_MODULE_DIR_ . 'zeyvro_connections/', FilesystemIterator::SKIP_DOTS)
                );
                foreach ($files as $file) {
                    if ($file->isFile() && strtolower($file->getExtension()) === 'php'
                        && !@opcache_invalidate($file->getPathname(), true)
                    ) {
                        $ok = false;
                    }
                }
            } catch (Throwable $e) {
                $ok = false;
            }
        }
        if (!$ok) {
            PrestaShopLogger::addLog(
                'zeyvro_connections upgrade 1.2.2: OPcache not invalidated, the server may still serve the old code',
                2, null, 'zeyvro_connections', 0, true
            );
        }
    }
    $module->clearAllCaches();

    return true;
}
