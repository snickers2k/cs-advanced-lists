{capture name="mainbox"}
<div class="ty-asl">
  <h1 class="ty-mainbox-title">{$asl_list.name|escape}</h1>

  <div class="ty-asl__topbar ty-well well">
    <div>
      {if $asl_list.type == "save_for_later"}
        <span class="ty-label">{__("advanced_saved_lists.save_for_later")}</span>
      {else}
        {if $asl_list.is_public == "Y"}
          <span class="ty-label">{__("advanced_saved_lists.public")}</span>
        {else}
          <span class="ty-label">{__("advanced_saved_lists.private")}</span>
        {/if}
      {/if}
      <span class="ty-muted">{$asl_items|count} {__("advanced_saved_lists.items")}</span>
    </div>

    {if $asl_list.type != "save_for_later"}
      <div class="ty-asl__share">
        {if $asl_share_url}
          <div class="ty-control-group">
            <label class="ty-control-group__label">{__("advanced_saved_lists.share_link")}</label>
            <input type="text" class="ty-input-text" readonly="readonly" value="{$asl_share_url|escape}" onclick="this.select();" />
          </div>
        {/if}

        {if $addons.advanced_saved_lists.allow_email_sharing == "Y"}
          <form action="{""|fn_url}" method="post" name="asl_share_email_form" class="cm-ajax">
            <input type="hidden" name="dispatch" value="saved_lists.share_email" />
            <input type="hidden" name="list_id" value="{$asl_list.list_id}" />
            <input type="hidden" name="redirect_url" value="{"saved_lists.view?list_id=`$asl_list.list_id`"|fn_url}" />

            <div class="ty-control-group">
              <label class="ty-control-group__label">{__("advanced_saved_lists.share_by_email")}</label>
              <input type="email" name="email" value="" class="ty-input-text" placeholder="name@example.com" />
            </div>
            {include file="buttons/button.tpl" but_role="submit" but_text=__("advanced_saved_lists.send") but_meta="ty-btn__primary"}
          </form>
        {/if}
      </div>
    {/if}
  </div>

  {if $asl_items}
    <div class="ty-asl__items">
      {foreach from=$asl_items item="it"}
        <div class="ty-asl__item ty-well well">
          <div class="ty-asl__item-main">
            <div class="ty-asl__item-image">
              {if $it.product.main_pair.icon}
                {include file="common/image.tpl" images=$it.product.main_pair.icon image_width=80 image_height=80}
              {/if}
            </div>

            <div class="ty-asl__item-info">
              <div class="ty-asl__item-title">
                <a href="{"products.view?product_id=`$it.product_id`"|fn_url}">{$it.product.product|default:__("advanced_saved_lists.product_unavailable")|escape}</a>
              </div>

              {if $it.product_options_array}
                <div class="ty-asl__item-options ty-muted">
                  {foreach from=$it.product_options_array key="opt_id" item="opt_val"}
                    <span>{__("advanced_saved_lists.option")} {$opt_id}: {$opt_val}</span>
                  {/foreach}
                </div>
              {/if}

              {if $it.note}
                <div class="ty-asl__item-note ty-muted">{$it.note|escape}</div>
              {/if}

              {if $it.warnings}
                <div class="ty-asl__warnings">
                  {foreach from=$it.warnings item="w"}
                    <div class="ty-error-text">{$w}</div>
                  {/foreach}
                </div>
              {/if}
            </div>
          </div>

          <div class="ty-asl__item-side">
            <div class="ty-asl__item-price">
              {if $it.product.price}
                {include file="common/price.tpl" value=$it.product.price}
                {if $it.stored_price && $it.product.price && $it.stored_price != $it.product.price}
                  <div class="ty-muted">
                    {__("advanced_saved_lists.was")} {include file="common/price.tpl" value=$it.stored_price}
                  </div>
                {/if}
              {/if}
            </div>

            <div class="ty-asl__item-qty">
              <form action="{""|fn_url}" method="post" class="cm-ajax">
                <input type="hidden" name="dispatch" value="saved_lists.update_amount" />
                <input type="hidden" name="item_id" value="{$it.item_id}" />
                <input type="hidden" name="redirect_url" value="{"saved_lists.view?list_id=`$asl_list.list_id`"|fn_url}" />
                <label class="ty-control-group__label">{__("quantity")}</label>
                <input type="number" name="amount" min="1" value="{$it.amount}" class="ty-input-text" style="max-width:120px;" />
                {include file="buttons/button.tpl" but_role="submit" but_text=__("save") but_meta="ty-btn ty-btn__secondary"}
              </form>
            </div>

            <div class="ty-asl__item-actions">
              <form action="{""|fn_url}" method="post" class="cm-ajax">
                <input type="hidden" name="dispatch" value="saved_lists.move_to_cart" />
                <input type="hidden" name="item_id" value="{$it.item_id}" />
                <input type="hidden" name="redirect_url" value="{"saved_lists.view?list_id=`$asl_list.list_id`"|fn_url}" />
                {include file="buttons/button.tpl" but_role="submit" but_text=__("advanced_saved_lists.move_to_cart") but_meta="ty-btn ty-btn__primary"}
              </form>

              <form action="{""|fn_url}" method="post" class="cm-ajax">
                <input type="hidden" name="dispatch" value="saved_lists.remove_item" />
                <input type="hidden" name="item_id" value="{$it.item_id}" />
                <input type="hidden" name="redirect_url" value="{"saved_lists.view?list_id=`$asl_list.list_id`"|fn_url}" />
                {include file="buttons/button.tpl" but_role="submit" but_text=__("remove") but_meta="ty-btn ty-btn__text"}
              </form>

              {if $asl_lists|count > 1}
                <form action="{""|fn_url}" method="post" class="cm-ajax">
                  <input type="hidden" name="dispatch" value="saved_lists.move_item" />
                  <input type="hidden" name="item_id" value="{$it.item_id}" />
                  <input type="hidden" name="redirect_url" value="{"saved_lists.view?list_id=`$asl_list.list_id`"|fn_url}" />
                  <label class="ty-control-group__label">{__("advanced_saved_lists.move_to_list")}</label>
                  <select name="to_list_id" class="ty-input-text">
                    {foreach from=$asl_lists item="l"}
                      {if $l.list_id != $asl_list.list_id}
                        <option value="{$l.list_id}">{$l.name|escape}</option>
                      {/if}
                    {/foreach}
                  </select>
                  {include file="buttons/button.tpl" but_role="submit" but_text=__("advanced_saved_lists.move") but_meta="ty-btn ty-btn__secondary"}
                </form>
              {/if}
            </div>
          </div>
        </div>
      {/foreach}
    </div>
  {else}
    <p class="ty-no-items">{__("no_data")}</p>
  {/if}

  <div class="ty-asl__back">
    <a class="ty-btn ty-btn__secondary" href="{"saved_lists.manage"|fn_url}">{__("advanced_saved_lists.back_to_lists")}</a>
  </div>
</div>
{/capture}

{include file="common/mainbox.tpl" title=$asl_list.name content=$smarty.capture.mainbox}
