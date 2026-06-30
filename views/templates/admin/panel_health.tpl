{**
 * panel_health.tpl — connection health status + AI API keys.
 * @license   https://opensource.org/licenses/MIT  MIT License
 *}

<div class="panel zv-panel" id="zv-panel-health">
  <div class="panel-heading">
    <i class="material-icons">monitor_heart</i>
    {l s='Connection status' mod='zeyvro_connections'}
  </div>
  <div class="panel-body">

    {* ── Connection status ── *}
    <div class="zv-section">
      <h4>{l s='Google APIs' mod='zeyvro_connections'}</h4>
      <table class="table zv-health-table">
        <tbody>
          <tr>
            <td><i class="material-icons">search</i> {l s='Google Search Console' mod='zeyvro_connections'}</td>
            <td>
              {if $zeyvro_conn_gsc_connected}
                <span class="zv-status-ok"><i class="material-icons">check_circle</i> {l s='Active' mod='zeyvro_connections'}</span>
                {if $zeyvro_conn_gsc_site}
                  &nbsp;<small class="text-muted">{$zeyvro_conn_gsc_site|escape:'html':'UTF-8'}</small>
                {/if}
              {else}
                <span class="zv-status-err"><i class="material-icons">cancel</i> {l s='Not connected' mod='zeyvro_connections'}</span>
              {/if}
            </td>
          </tr>
          <tr>
            <td><i class="material-icons">analytics</i> {l s='Google Analytics GA4' mod='zeyvro_connections'}</td>
            <td>
              {if $zeyvro_conn_ga4_connected}
                <span class="zv-status-ok"><i class="material-icons">check_circle</i> {l s='Active' mod='zeyvro_connections'}</span>
                {if $zeyvro_conn_ga4_property}
                  &nbsp;<small class="text-muted">{l s='Property' mod='zeyvro_connections'} {$zeyvro_conn_ga4_property|escape:'html':'UTF-8'}</small>
                {/if}
              {else}
                <span class="zv-status-err"><i class="material-icons">cancel</i> {l s='Not connected' mod='zeyvro_connections'}</span>
              {/if}
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    {* ── AI API Keys ── *}
    <div class="zv-section">
      <h4>{l s='AI keys (for modules that need them)' mod='zeyvro_connections'}</h4>
      <p class="zv-hint">
        {l s='These keys are optional. They are used by Zeyvro paid modules that offer AI features.' mod='zeyvro_connections'}
      </p>

      <form method="post" action="{$zeyvro_conn_admin_link|escape:'html':'UTF-8'}">
        <input type="hidden" name="submitZeyvroConnAiKeys" value="1">

        {* Gemini *}
        <div class="form-group zv-ai-row">
          <label>
            <span class="zv-ai-provider">Gemini (Google)</span>
            {if $zeyvro_conn_ai_gemini_set}
              <span class="zv-badge zv-badge-ok">{l s='Configured' mod='zeyvro_connections'}</span>
            {else}
              <span class="zv-badge zv-badge-warn">{l s='Not configured' mod='zeyvro_connections'}</span>
            {/if}
          </label>
          <div class="input-group">
            <input type="password" name="ZEYVRO_CONN_AI_GEMINI_KEY" id="zv-key-gemini"
                   class="form-control" autocomplete="new-password"
                   placeholder="{if $zeyvro_conn_ai_gemini_set}••••••••••••{else}AIza...{/if}">
            <span class="input-group-btn">
              <button type="button" class="btn btn-default" onclick="zvTestAiKey('gemini')">
                <i class="material-icons">check</i> {l s='Test' mod='zeyvro_connections'}
              </button>
            </span>
          </div>
          <div id="zv-test-gemini" class="zv-test-result"></div>
        </div>

        {* OpenAI *}
        <div class="form-group zv-ai-row">
          <label>
            <span class="zv-ai-provider">OpenAI</span>
            {if $zeyvro_conn_ai_openai_set}
              <span class="zv-badge zv-badge-ok">{l s='Configured' mod='zeyvro_connections'}</span>
            {else}
              <span class="zv-badge zv-badge-warn">{l s='Not configured' mod='zeyvro_connections'}</span>
            {/if}
          </label>
          <div class="input-group">
            <input type="password" name="ZEYVRO_CONN_AI_OPENAI_KEY" id="zv-key-openai"
                   class="form-control" autocomplete="new-password"
                   placeholder="{if $zeyvro_conn_ai_openai_set}••••••••••••{else}sk-...{/if}">
            <span class="input-group-btn">
              <button type="button" class="btn btn-default" onclick="zvTestAiKey('openai')">
                <i class="material-icons">check</i> {l s='Test' mod='zeyvro_connections'}
              </button>
            </span>
          </div>
          <div id="zv-test-openai" class="zv-test-result"></div>
        </div>

        {* Claude / Anthropic *}
        <div class="form-group zv-ai-row">
          <label>
            <span class="zv-ai-provider">Claude (Anthropic)</span>
            {if $zeyvro_conn_ai_claude_set}
              <span class="zv-badge zv-badge-ok">{l s='Configured' mod='zeyvro_connections'}</span>
            {else}
              <span class="zv-badge zv-badge-warn">{l s='Not configured' mod='zeyvro_connections'}</span>
            {/if}
          </label>
          <div class="input-group">
            <input type="password" name="ZEYVRO_CONN_AI_CLAUDE_KEY" id="zv-key-claude"
                   class="form-control" autocomplete="new-password"
                   placeholder="{if $zeyvro_conn_ai_claude_set}••••••••••••{else}sk-ant-...{/if}">
            <span class="input-group-btn">
              <button type="button" class="btn btn-default" onclick="zvTestAiKey('claude')">
                <i class="material-icons">check</i> {l s='Test' mod='zeyvro_connections'}
              </button>
            </span>
          </div>
          <div id="zv-test-claude" class="zv-test-result"></div>
        </div>

        <button type="submit" class="btn btn-primary">
          <i class="material-icons">save</i>
          {l s='Save AI keys' mod='zeyvro_connections'}
        </button>
      </form>
    </div>

  </div>{* /panel-body *}
</div>

<script>
function zvTestAiKey(provider) {
  var resultEl = document.getElementById('zv-test-' + provider);
  resultEl.innerHTML = '<span class="zv-testing">{l s="Checking..." mod="zeyvro_connections" js=1}</span>';

  fetch('{$zeyvro_conn_admin_link|escape:"javascript":"UTF-8"}&ajax=1&action=testAiKey', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'testAiKey=1&provider=' + encodeURIComponent(provider)
         + '&token={$zeyvro_conn_token|escape:"javascript":"UTF-8"}'
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    if (data.valid) {
      resultEl.innerHTML = '<span class="zv-status-ok"><i class="material-icons">check_circle</i> {l s="Key is valid" mod="zeyvro_connections" js=1}</span>';
    } else {
      resultEl.innerHTML = '<span class="zv-status-err"><i class="material-icons">cancel</i> ' + (data.message || '{l s="Unknown error" mod="zeyvro_connections" js=1}') + '</span>';
    }
  })
  .catch(function() {
    resultEl.innerHTML = '<span class="zv-status-err">{l s="Network error" mod="zeyvro_connections" js=1}</span>';
  });
}
</script>
