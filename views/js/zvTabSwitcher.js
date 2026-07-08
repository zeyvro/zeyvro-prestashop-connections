/**
 * @license   https://opensource.org/licenses/MIT  MIT License
 * @copyright 2026 Zeyvro
 */
/*
 * zvTabSwitcher — helper de pestanas compartido por los modulos Zeyvro.
 * Patron zcTab (zeyvro_checkout): toggle de panes por ID + persistencia en
 * localStorage. Generico: auto-descubre las pestanas desde el DOM (no hace
 * falta enumerar claves a mano) y usa un storageKey propio por modulo para
 * no colisionar con otros modulos Zeyvro co-instalados en el mismo BO.
 *
 * Copiar VERBATIM a <modulo>/views/js/zvTabSwitcher.js (mismo patron que
 * classes/ZeyvroModuleTrait.php). Uso en la plantilla:
 *
 *   <ul class="nav nav-tabs">
 *     <li id="zvconn-li-oauth"><a href="#" onclick="zvConnTab('oauth');return false">OAuth</a></li>
 *     <li id="zvconn-li-health"><a href="#" onclick="zvConnTab('health');return false">Salud</a></li>
 *   </ul>
 *   <div id="zvconn-pane-oauth">...</div>
 *   <div id="zvconn-pane-health" style="display:none">...</div>
 *
 *   <script src="{$module_dir|escape:'html':'UTF-8'}views/js/zvTabSwitcher.js"></script>
 *   <script>
 *     window.zvConnTab = zvTabSwitcher.create({
 *       prefix: 'zvconn',            // usado en '<prefix>-pane-<key>' / '<prefix>-li-<key>'
 *       storageKey: 'zvconn_active_tab',
 *       defaultKey: 'oauth'
 *     });
 *   </script>
 *
 * Cada modulo hijo debe usar un 'prefix'/'storageKey' propio (p.ej. 'zvfaro',
 * 'zvseo') para no pisar el estado de otro modulo Zeyvro instalado a la vez.
 */
(function () {
  'use strict';

  function create(options) {
    options = options || {};
    var prefix     = options.prefix || 'zv';
    var storageKey = options.storageKey || (prefix + '_active_tab');
    var defaultKey = options.defaultKey || null;
    var paneAttr   = prefix + '-pane-';
    var liAttr     = prefix + '-li-';

    function keys() {
      var panes = document.querySelectorAll('[id^="' + paneAttr + '"]');
      var found = [];
      panes.forEach(function (el) {
        found.push(el.id.substring(paneAttr.length));
      });
      return found;
    }

    function show(key) {
      keys().forEach(function (k) {
        var pane = document.getElementById(paneAttr + k);
        var li   = document.getElementById(liAttr + k);
        if (pane) { pane.style.display = (k === key) ? '' : 'none'; }
        if (li)   { li.className       = (k === key) ? 'active' : ''; }
      });
      try { localStorage.setItem(storageKey, key); } catch (e) { /* Safari privado: ignorar */ }
    }

    function restore() {
      var stored = null;
      try { stored = localStorage.getItem(storageKey); } catch (e) { /* Safari privado: ignorar */ }
      var initial = stored || defaultKey || keys()[0];
      if (initial) { show(initial); }
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', restore);
    } else {
      restore();
    }

    return show;
  }

  window.zvTabSwitcher = { create: create };
}());
