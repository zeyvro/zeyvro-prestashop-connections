-- zeyvro_connections — uninstall.sql
-- MANUAL CLEANUP (NOT executed automatically on uninstall).
-- The module uninstall is PRESERVATIVE: config keys survive.
-- Run this manually in your DB client ONLY for a complete removal.

-- Clean up config keys:
-- DELETE FROM `PREFIX_configuration` WHERE `name` LIKE 'ZEYVRO_CONN_%';
-- DELETE FROM `PREFIX_configuration` WHERE `name` = 'ZEYVROCONNECTIONS_VERSION';
-- DELETE FROM `PREFIX_configuration` WHERE `name` = 'ZEYVRO_CONN_TABV';

-- Drop the generic API response cache (safe to drop any time, non-preservative):
-- DROP TABLE IF EXISTS `PREFIX_zeyvro_connections_cache`;
