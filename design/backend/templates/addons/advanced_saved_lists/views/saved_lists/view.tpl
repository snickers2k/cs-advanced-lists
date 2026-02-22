{capture name="mainbox"}
<div class="items-container">
  <h3>{$asl_admin_list.name|escape}</h3>
  <p>
    <strong>{__("advanced_saved_lists.owner")}:</strong> {$asl_admin_list.user_email|default:"—"|escape}<br />
    <strong>{__("advanced_saved_lists.type")}:</strong> {$asl_admin_list.type|escape}<br />
    <strong>{__("advanced_saved_lists.public")}:</strong> {$asl_admin_list.is_public|escape}<br />
    <strong>{__("advanced_saved_lists.share_hash")}:</strong> {$asl_admin_list.share_hash|escape}
  </p>

  {if $asl_admin_items}
    <table class="table table-middle">
      <thead>
        <tr>
          <th>{__("product")}</th>
          <th>{__("quantity")}</th>
          <th>{__("advanced_saved_lists.stored_price")}</th>
          <th>{__("advanced_saved_lists.updated")}</th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$asl_admin_items item="it"}
          <tr>
            <td>{$it.product_id}</td>
            <td>{$it.amount}</td>
            <td>{$it.stored_price}</td>
            <td>{$it.updated_timestamp|date_format:"%Y-%m-%d %H:%M"}</td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {else}
    <p class="no-items">{__("no_data")}</p>
  {/if}
</div>
{/capture}

{include file="common/mainbox.tpl" title=__("advanced_saved_lists.admin_saved_lists") content=$smarty.capture.mainbox}
