{**
 * panel_dashboard.tpl — "Your Google numbers" dashboard card (hook displayDashboardTop).
 * Read-only. Only rendered if at least one service is connected.
 * @license   https://opensource.org/licenses/MIT  MIT License
 *}

<div class="panel zv-panel zv-dashboard-card col-lg-6">
  <div class="panel-heading">
    <i class="material-icons">bar_chart</i>
    {l s='Your Google numbers — last 28 days' mod='zeyvro_connections'}
    <small style="margin-left:auto; font-weight:400; font-size:12px">
      <a href="{$zeyvro_conn_admin_url|escape:'html':'UTF-8'}" style="color:#fff;text-decoration:underline">
        {l s='Configure' mod='zeyvro_connections'}
      </a>
    </small>
  </div>
  <div class="panel-body" style="padding:0">

    {* ── GSC block ── *}
    {if $zeyvro_conn_gsc_connected}
      {if isset($zeyvro_conn_gsc.error)}
        <div class="zv-not-connected">
          <i class="material-icons">warning</i>
          {l s='Error loading Search Console data' mod='zeyvro_connections'}
        </div>
      {else}
        <div class="zv-kpi-row">
          <div class="zv-kpi">
            <div class="zv-kpi-value">{$zeyvro_conn_gsc.clicks|intval|number_format:0:',':'.'}</div>
            <div class="zv-kpi-label">{l s='Clicks (GSC)' mod='zeyvro_connections'}</div>
          </div>
          <div class="zv-kpi">
            <div class="zv-kpi-value">{$zeyvro_conn_gsc.impressions|intval|number_format:0:',':'.'}</div>
            <div class="zv-kpi-label">{l s='Impressions (GSC)' mod='zeyvro_connections'}</div>
          </div>
        </div>

        {if $zeyvro_conn_gsc.top_queries}
          <div class="zv-top-queries">
            <h5>{l s='Top 5 queries (clicks)' mod='zeyvro_connections'}</h5>
            <table>
              <thead>
                <tr>
                  <th>{l s='Query' mod='zeyvro_connections'}</th>
                  <th style="text-align:right">{l s='Clicks' mod='zeyvro_connections'}</th>
                  <th style="text-align:right">{l s='Pos.' mod='zeyvro_connections'}</th>
                </tr>
              </thead>
              <tbody>
                {foreach $zeyvro_conn_gsc.top_queries as $row}
                  <tr>
                    <td>{$row.query|escape:'html':'UTF-8'}</td>
                    <td style="text-align:right">{$row.clicks|intval}</td>
                    <td style="text-align:right">{$row.position|escape:'html':'UTF-8'}</td>
                  </tr>
                {/foreach}
              </tbody>
            </table>
          </div>
        {/if}
      {/if}
    {/if}

    {* ── GA4 block ── *}
    {if $zeyvro_conn_ga4_connected}
      {if isset($zeyvro_conn_ga4.error)}
        <div class="zv-not-connected">
          <i class="material-icons">warning</i>
          {l s='Error loading Google Analytics GA4 data' mod='zeyvro_connections'}
        </div>
      {else}
        <div class="zv-kpi-row" {if $zeyvro_conn_gsc_connected}style="border-top:1px solid #f0f0f0"{/if}>
          <div class="zv-kpi">
            <div class="zv-kpi-value">{$zeyvro_conn_ga4.sessions|intval|number_format:0:',':'.'}</div>
            <div class="zv-kpi-label">{l s='Sessions (GA4)' mod='zeyvro_connections'}</div>
          </div>
          <div class="zv-kpi">
            <div class="zv-kpi-value">{$zeyvro_conn_ga4.active_users|intval|number_format:0:',':'.'}</div>
            <div class="zv-kpi-label">{l s='Active users (GA4)' mod='zeyvro_connections'}</div>
          </div>
        </div>
      {/if}
    {/if}

  </div>{* /panel-body *}
</div>
