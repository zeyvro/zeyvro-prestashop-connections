/**
 * @license   https://opensource.org/licenses/MIT  MIT License
 * @copyright 2026 Zeyvro
 */
/* zeyvro_connections — admin JS */
/* global zvConnAdminUrl, zvConnToken */

(function () {
  'use strict';

  /**
   * Test an AI provider key via AJAX.
   * Called from panel_health.tpl onclick.
   *
   * @param {string} provider 'gemini'|'openai'|'claude'
   */
  window.zvTestAiKey = function (provider) {
    var resultEl = document.getElementById('zv-test-' + provider);
    if (!resultEl) { return; }

    resultEl.innerHTML = '<span class="zv-testing">Comprobando…</span>';

    var adminUrl = (window.zvConnAdminUrl || '');
    var token    = (window.zvConnToken    || '');

    fetch(adminUrl + '&ajax=1&action=testAiKey', {
      method  : 'POST',
      headers : { 'Content-Type': 'application/x-www-form-urlencoded' },
      body    : 'testAiKey=1&provider=' + encodeURIComponent(provider)
              + '&token=' + encodeURIComponent(token),
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.valid) {
          resultEl.innerHTML =
            '<span class="zv-status-ok"><i class="material-icons">check_circle</i> Clave válida</span>';
        } else {
          var msg = (data && data.message) ? data.message : 'Error desconocido';
          resultEl.innerHTML =
            '<span class="zv-status-err"><i class="material-icons">cancel</i> ' +
            escHtml(msg) + '</span>';
        }
      })
      .catch(function () {
        resultEl.innerHTML =
          '<span class="zv-status-err"><i class="material-icons">cancel</i> Error de red</span>';
      });
  };

  /**
   * Copy the OAuth callback URL to clipboard.
   */
  window.zvCopyCallback = function () {
    var el = document.getElementById('zv-callback-url');
    if (!el) { return; }
    var url = el.innerText || el.textContent || '';
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function () {
        alert('URL copiada al portapapeles');
      });
    } else {
      var ta = document.createElement('textarea');
      ta.value = url;
      ta.style.position = 'fixed';
      ta.style.opacity  = '0';
      document.body.appendChild(ta);
      ta.focus();
      ta.select();
      try { document.execCommand('copy'); } catch (e) {}
      document.body.removeChild(ta);
      alert('URL copiada al portapapeles');
    }
  };

  function escHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }
}());
