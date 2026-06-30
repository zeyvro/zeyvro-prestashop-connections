{**
 * panel_oauth.tpl — OAuth credentials + connect/disconnect for GSC & GA4.
 *}

<div class="panel zv-panel" id="zv-panel-oauth">
  <div class="panel-heading">
    <i class="material-icons">link</i>
    {l s='Google OAuth — Tus credenciales' mod='zeyvro_connections'}
  </div>
  <div class="panel-body">

    {* ── Step 1: BYO credentials ── *}
    <div class="zv-section">
      <h4>{l s='Paso 1: Credenciales de tu proyecto Google Cloud' mod='zeyvro_connections'}</h4>
      <p class="zv-hint">
        {l s='Crea un proyecto en console.cloud.google.com, activa "Search Console API" y "Google Analytics Data API", crea credenciales OAuth 2.0 (tipo Web) y añade la siguiente URI de callback:' mod='zeyvro_connections'}
      </p>
      <div class="zv-callback-url">
        <code id="zv-callback-url">{$zeyvro_conn_callback_url|escape:'html':'UTF-8'}</code>
        <button type="button" class="btn btn-xs btn-default" onclick="zvCopyCallback()">
          <i class="material-icons" style="font-size:14px">content_copy</i>
        </button>
      </div>

      <form method="post" action="{$zeyvro_conn_admin_link|escape:'html':'UTF-8'}">
        <input type="hidden" name="submitZeyvroConnOAuth" value="1">
        <div class="form-group">
          <label for="zv-client-id">{l s='Client ID' mod='zeyvro_connections'}</label>
          <input type="text" id="zv-client-id" name="ZEYVRO_CONN_OAUTH_CLIENT_ID"
                 class="form-control" autocomplete="off"
                 value="{$zeyvro_conn_client_id|escape:'html':'UTF-8'}"
                 placeholder="xxxxxxxx.apps.googleusercontent.com">
        </div>
        <div class="form-group">
          <label for="zv-client-secret">{l s='Client Secret' mod='zeyvro_connections'}</label>
          <input type="password" id="zv-client-secret" name="ZEYVRO_CONN_OAUTH_CLIENT_SECRET"
                 class="form-control" autocomplete="new-password"
                 value="" placeholder="{l s='Deja vacío para no cambiar' mod='zeyvro_connections'}">
        </div>
        <button type="submit" class="btn btn-primary">
          <i class="material-icons">save</i>
          {l s='Guardar credenciales' mod='zeyvro_connections'}
        </button>
      </form>
    </div>

    {* ── Step 2: Connect GSC ── *}
    <div class="zv-section">
      <h4>
        {l s='Paso 2a: Conectar Google Search Console' mod='zeyvro_connections'}
        {if $zeyvro_conn_gsc_connected}
          <span class="zv-badge zv-badge-ok">{l s='Conectado' mod='zeyvro_connections'}</span>
        {else}
          <span class="zv-badge zv-badge-err">{l s='No conectado' mod='zeyvro_connections'}</span>
        {/if}
      </h4>

      {if $zeyvro_conn_gsc_connected}
        {* Site selector *}
        {if $zeyvro_conn_gsc_sites}
          <form method="post" action="{$zeyvro_conn_admin_link|escape:'html':'UTF-8'}">
            <input type="hidden" name="submitZeyvroConnGscSite" value="1">
            <div class="form-group">
              <label>{l s='Propiedad activa (GSC)' mod='zeyvro_connections'}</label>
              <select name="ZEYVRO_CONN_GSC_SITE_URL" class="form-control">
                {foreach $zeyvro_conn_gsc_sites as $site}
                  <option value="{$site|escape:'html':'UTF-8'}"
                    {if $zeyvro_conn_gsc_site == $site}selected{/if}>
                    {$site|escape:'html':'UTF-8'}
                  </option>
                {/foreach}
              </select>
            </div>
            <button type="submit" class="btn btn-default">
              {l s='Guardar propiedad GSC' mod='zeyvro_connections'}
            </button>
          </form>
        {else}
          <p class="zv-hint">{l s='No se encontraron propiedades verificadas en tu cuenta.' mod='zeyvro_connections'}</p>
        {/if}

        <form method="post" action="{$zeyvro_conn_admin_link|escape:'html':'UTF-8'}" style="margin-top:10px">
          <input type="hidden" name="disconnectGsc" value="1">
          <button type="submit" class="btn btn-danger btn-sm">
            <i class="material-icons">link_off</i>
            {l s='Desconectar GSC' mod='zeyvro_connections'}
          </button>
        </form>

      {else}
        {if $zeyvro_conn_client_id}
          <a href="{$zeyvro_conn_gsc_auth_url|escape:'html':'UTF-8'}" class="btn btn-primary">
            <i class="material-icons">open_in_new</i>
            {l s='Conectar con Google (GSC)' mod='zeyvro_connections'}
          </a>
        {else}
          <p class="alert alert-warning">
            {l s='Guarda primero el Client ID y Client Secret.' mod='zeyvro_connections'}
          </p>
        {/if}
      {/if}
    </div>

    {* ── Step 2b: Connect GA4 ── *}
    <div class="zv-section">
      <h4>
        {l s='Paso 2b: Conectar Google Analytics GA4' mod='zeyvro_connections'}
        {if $zeyvro_conn_ga4_connected}
          <span class="zv-badge zv-badge-ok">{l s='Conectado' mod='zeyvro_connections'}</span>
        {else}
          <span class="zv-badge zv-badge-err">{l s='No conectado' mod='zeyvro_connections'}</span>
        {/if}
      </h4>

      {if $zeyvro_conn_ga4_connected}
        {if $zeyvro_conn_ga4_props}
          <form method="post" action="{$zeyvro_conn_admin_link|escape:'html':'UTF-8'}">
            <input type="hidden" name="submitZeyvroConnGa4Property" value="1">
            <div class="form-group">
              <label>{l s='Propiedad activa (GA4)' mod='zeyvro_connections'}</label>
              <select name="ZEYVRO_CONN_GA4_PROPERTY_ID" class="form-control">
                {foreach $zeyvro_conn_ga4_props as $prop}
                  <option value="{$prop.id|escape:'html':'UTF-8'}"
                    {if $zeyvro_conn_ga4_property == $prop.id}selected{/if}>
                    {$prop.name|escape:'html':'UTF-8'} ({$prop.account|escape:'html':'UTF-8'})
                  </option>
                {/foreach}
              </select>
            </div>
            <button type="submit" class="btn btn-default">
              {l s='Guardar propiedad GA4' mod='zeyvro_connections'}
            </button>
          </form>
        {else}
          <p class="zv-hint">{l s='No se encontraron propiedades GA4 en tu cuenta.' mod='zeyvro_connections'}</p>
        {/if}

        <form method="post" action="{$zeyvro_conn_admin_link|escape:'html':'UTF-8'}" style="margin-top:10px">
          <input type="hidden" name="disconnectGa4" value="1">
          <button type="submit" class="btn btn-danger btn-sm">
            <i class="material-icons">link_off</i>
            {l s='Desconectar GA4' mod='zeyvro_connections'}
          </button>
        </form>

      {else}
        {if $zeyvro_conn_client_id}
          <a href="{$zeyvro_conn_ga4_auth_url|escape:'html':'UTF-8'}" class="btn btn-primary">
            <i class="material-icons">open_in_new</i>
            {l s='Conectar con Google (GA4)' mod='zeyvro_connections'}
          </a>
        {else}
          <p class="alert alert-warning">
            {l s='Guarda primero el Client ID y Client Secret.' mod='zeyvro_connections'}
          </p>
        {/if}
      {/if}
    </div>

  </div>{* /panel-body *}
</div>

<script>
function zvCopyCallback() {
  var url = document.getElementById('zv-callback-url').innerText;
  navigator.clipboard.writeText(url).then(function() {
    alert('{l s="URL copiada al portapapeles" mod="zeyvro_connections" js=1}');
  });
}
</script>
