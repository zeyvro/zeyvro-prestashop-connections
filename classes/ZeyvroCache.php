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
 * ZeyvroCache - Cache generica en base de datos para respuestas de API.
 *
 * Misma tabla para cualquier llamada cacheable del modulo (GSC, GA4,
 * URL Inspection, LLM...). Sin dependencias de proveedor concreto.
 */
class ZeyvroCache
{
    const TABLE = _DB_PREFIX_ . 'zeyvro_connections_cache';

    /* =========================================================================
     * INSTALACION / DESINSTALACION
     * ======================================================================= */

    public static function installSql(): bool
    {
        return (bool) Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . self::TABLE . '` (
                `id_cache`   INT(11)      NOT NULL AUTO_INCREMENT,
                `cache_key`  VARCHAR(255) NOT NULL,
                `cache_data` LONGTEXT     NOT NULL,
                `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `expires_at` DATETIME     NOT NULL,
                PRIMARY KEY (`id_cache`),
                UNIQUE KEY `cache_key` (`cache_key`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function uninstallSql(): bool
    {
        return (bool) Db::getInstance()->execute(
            'DROP TABLE IF EXISTS `' . self::TABLE . '`'
        );
    }

    /* =========================================================================
     * LECTURA / ESCRITURA
     * ======================================================================= */

    public static function get(string $key)
    {
        try {
            $row = Db::getInstance()->getRow(
                'SELECT cache_data FROM `' . self::TABLE . '`
                 WHERE cache_key = \'' . pSQL($key) . '\'
                   AND expires_at > NOW()'
            );

            if ($row && isset($row['cache_data'])) {
                return json_decode($row['cache_data'], true);
            }

            return false;
        } catch (Exception $e) {
            return false;
        }
    }

    public static function set(string $key, $data, int $ttl = 0): bool
    {
        if (!$ttl) {
            $ttl = (int) Configuration::get('ZEYVRO_CONN_CACHE_TTL') ?: 3600;
        }

        $expires = date('Y-m-d H:i:s', time() + $ttl);
        $serialized = pSQL(json_encode($data), true);

        try {
            // UPSERT
            return Db::getInstance()->execute(
                'INSERT INTO `' . self::TABLE . '` (cache_key, cache_data, expires_at)
                 VALUES (\'' . pSQL($key) . '\', \'' . $serialized . '\', \'' . $expires . '\')
                 ON DUPLICATE KEY UPDATE
                    cache_data  = VALUES(cache_data),
                    expires_at  = VALUES(expires_at),
                    created_at  = NOW()'
            );
        } catch (Exception $e) {
            return false;
        }
    }

    public static function delete(string $key): bool
    {
        try {
            return Db::getInstance()->execute(
                'DELETE FROM `' . self::TABLE . '` WHERE cache_key = \'' . pSQL($key) . '\''
            );
        } catch (Exception $e) {
            return false;
        }
    }

    public static function flush(): bool
    {
        try {
            return Db::getInstance()->execute('TRUNCATE `' . self::TABLE . '`');
        } catch (Exception $e) {
            return false;
        }
    }

    public static function cleanup(): int
    {
        try {
            Db::getInstance()->execute(
                'DELETE FROM `' . self::TABLE . '` WHERE expires_at < NOW()'
            );

            return Db::getInstance()->Affected_Rows();
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Envuelve una llamada cara (API) con cache automatico.
     * Si hay HIT devuelve el valor cacheado; si hay MISS ejecuta $callback,
     * cachea el resultado (si no es false/null) y lo devuelve.
     *
     * @param string   $key      Clave unica de cache
     * @param callable $callback Funcion sin argumentos que devuelve el dato a cachear
     * @param int      $ttl      Segundos de validez (0 = usar ZEYVRO_CONN_CACHE_TTL)
     *
     * @return mixed
     */
    public static function remember(string $key, callable $callback, int $ttl = 0)
    {
        $cached = self::get($key);
        if ($cached !== false) {
            return $cached;
        }

        $fresh = $callback();
        if ($fresh !== false && $fresh !== null) {
            self::set($key, $fresh, $ttl);
        }

        return $fresh;
    }
}
