{capture name="mainbox"}
<form action="{""|fn_url}" method="get" name="asl_admin_search" class="form-horizontal form-edit">
  <input type="hidden" name="dispatch" value="saved_lists.manage" />

  <div class="well well-small">
    <div class="control-group">
      <label class="control-label">{__("search")}</label>
      <div class="controls">
        <input type="text" name="q" value="{$smarty.request.q|default:''|escape}" class="input-large" />
        <select name="type" class="input-medium">
          <option value="">{__("all")}</option>
          <option value="list" {if $smarty.request.type=="list"}selected{/if}>{__("advanced_saved_lists.list")}</option>
          <option value="save_for_later" {if $smarty.request.type=="save_for_later"}selected{/if}>{__("advanced_saved_lists.save_for_later")}</option>
        </select>
        {include file="buttons/search.tpl" but_name="dispatch[saved_lists.manage]"}
      </div>
    </div>
  </div>
</form>

{if $asl_admin_lists}
  {include file="common/pagination.tpl" search=$search}

  <table class="table table-middle">
    <thead>
      <tr>
        <th width="40%">{__("name")}</th>
        <th width="20%">{__("advanced_saved_lists.owner")}</th>
        <th width="10%">{__("advanced_saved_lists.type")}</th>
        <th width="10%">{__("advanced_saved_lists.items")}</th>
        <th width="10%">{__("status")}</th>
        <th width="10%">&nbsp;</th>
      </tr>
    </thead>
    <tbody>
      {foreach from=$asl_admin_lists item="l"}
        <tr>
          <td><a href="{"saved_lists.view?list_id=`$l.list_id`"|fn_url}">{$l.name|escape}</a></td>
          <td>{$l.user_email|default:"—"|escape}</td>
          <td>{$l.type|escape}</td>
          <td>{$l.items_count}</td>
          <td>{$l.status}</td>
          <td class="right">
            <div class="btn-group">
              <a class="btn btn-mini" href="{"saved_lists.view?list_id=`$l.list_id`"|fn_url}">{__("view")}</a>
              <a class="btn btn-mini btn-danger cm-confirm" href="{"saved_lists.delete?list_id=`$l.list_id`"|fn_url}">{__("delete")}</a>
            </div>
          </td>
        </tr>
      {/foreach}
    </tbody>
  </table>

  {include file="common/pagination.tpl" search=$search}
{else}
  <p class="no-items">{__("no_data")}</p>
{/if}
{/capture}

{include file="common/mainbox.tpl" title=__("advanced_saved_lists.admin_saved_lists") content=$smarty.capture.mainbox}
