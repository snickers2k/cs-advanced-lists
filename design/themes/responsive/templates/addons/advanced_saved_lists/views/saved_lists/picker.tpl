<div class="ty-asl-picker">
  <h3>{__("advanced_saved_lists.add_to_list")}</h3>

  {if $asl_lists}
    <form action="{""|fn_url}" method="post" class="cm-ajax">
      <input type="hidden" name="dispatch" value="saved_lists.add" />
      <input type="hidden" name="product_id" value="{$asl_product_id}" />
      <input type="hidden" name="amount" value="{$asl_amount|default:1}" />
      <input type="hidden" name="redirect_url" value="{$config.current_url|fn_url}" />
      {if $asl_product_options}
        {foreach from=$asl_product_options key="k" item="v"}
          {* Best-effort: keep posted options (may be empty in lists) *}
          <input type="hidden" name="product_options[{$k}]" value="{$v}" />
        {/foreach}
      {/if}

      <div class="ty-control-group">
        <label class="ty-control-group__label">{__("advanced_saved_lists.choose_list")}</label>
        <select name="list_id" class="ty-input-text">
          {foreach from=$asl_lists item="l"}
            <option value="{$l.list_id}">{$l.name|escape}</option>
          {/foreach}
        </select>
      </div>

      <div class="buttons-container">
        {include file="buttons/button.tpl" but_role="submit" but_text=__("advanced_saved_lists.add") but_meta="ty-btn__primary"}
      </div>
    </form>
  {/if}

  <hr />

  <form action="{""|fn_url}" method="post" class="cm-ajax">
    <input type="hidden" name="dispatch" value="saved_lists.create_and_add" />
    <input type="hidden" name="product_id" value="{$asl_product_id}" />
    <input type="hidden" name="amount" value="{$asl_amount|default:1}" />
    <input type="hidden" name="redirect_url" value="{$config.current_url|fn_url}" />

    <div class="ty-control-group">
      <label class="ty-control-group__label">{__("advanced_saved_lists.new_list_name")}</label>
      <input type="text" name="name" value="" class="ty-input-text" maxlength="255" />
    </div>

    {if $addons.advanced_saved_lists.allow_public_lists == "Y"}
      <div class="ty-control-group">
        <label class="ty-control-group__label">{__("advanced_saved_lists.privacy")}</label>
        <label class="ty-radio">
          <input type="radio" name="is_public" value="N" checked="checked" /> {__("advanced_saved_lists.private")}
        </label>
        <label class="ty-radio">
          <input type="radio" name="is_public" value="Y" /> {__("advanced_saved_lists.public")}
        </label>
      </div>
    {/if}

    <div class="buttons-container">
      {include file="buttons/button.tpl" but_role="submit" but_text=__("advanced_saved_lists.create_and_add") but_meta="ty-btn__secondary"}
    </div>
  </form>
</div>
