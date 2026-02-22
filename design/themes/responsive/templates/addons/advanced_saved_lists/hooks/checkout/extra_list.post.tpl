{if $addons.advanced_saved_lists.enable_in_cart == "Y" && $asl_save_for_later_list && $asl_save_for_later_items}
  <div class="ty-asl-cart ty-well well">
    <h3>{__("advanced_saved_lists.saved_for_later_in_cart")}</h3>

    {foreach from=$asl_save_for_later_items item="it"}
      <div class="ty-asl-cart__item">
        <div class="ty-asl-cart__item-title">
  <a href="{{"products.view?product_id=`$it.product_id`"|fn_url}}">{{$it.product.product|default:__("advanced_saved_lists.product_unavailable")|escape}}</a>

  {{if $it.badge_unavailable == "Y"}}
    <span class="ty-label ty-label--warning">{{__("advanced_saved_lists.badge_unavailable")}}</span>
  {{/if}}
  {{if $it.badge_low_stock == "Y"}}
    <span class="ty-label ty-label--warning">{{__("advanced_saved_lists.badge_low_stock")}}</span>
  {{/if}}
  {{if $it.badge_price_changed == "Y"}}
    <span class="ty-label ty-label--info">{{__("advanced_saved_lists.badge_price_changed")}}</span>
  {{/if}}

  {{if $it.warnings}}
    {{foreach from=$it.warnings item="w"}}
      <div class="ty-error-text">{{$w}}</div>
    {{/foreach}}
  {{/if}}
</div>
            {/foreach}
          {/if}
        </div>

        <div class="ty-asl-cart__item-actions">
          <form action="{""|fn_url}" method="post" class="inline">
            <input type="hidden" name="dispatch" value="saved_lists.move_to_cart" />
            <input type="hidden" name="item_id" value="{$it.item_id}" />
            <input type="hidden" name="redirect_url" value="{"checkout.cart"|fn_url}" />
            {include file="buttons/button.tpl" but_role="submit" but_text=__("advanced_saved_lists.move_to_cart") but_meta="ty-btn ty-btn__primary"}
          </form>

          <form action="{""|fn_url}" method="post" class="inline">
            <input type="hidden" name="dispatch" value="saved_lists.remove_item" />
            <input type="hidden" name="item_id" value="{$it.item_id}" />
            <input type="hidden" name="redirect_url" value="{"checkout.cart"|fn_url}" />
            {include file="buttons/button.tpl" but_role="submit" but_text=__("remove") but_meta="ty-btn ty-btn__text"}
          </form>

          {if $asl_lists|count > 1}
            <form action="{""|fn_url}" method="post" class="inline">
              <input type="hidden" name="dispatch" value="saved_lists.move_item" />
              <input type="hidden" name="item_id" value="{$it.item_id}" />
              <input type="hidden" name="redirect_url" value="{"checkout.cart"|fn_url}" />
              <select name="to_list_id" class="ty-input-text">
                {foreach from=$asl_lists item="l"}
                  {if $l.list_id != $asl_save_for_later_list.list_id}
                    <option value="{$l.list_id}">{$l.name|escape}</option>
                  {/if}
                {/foreach}
              </select>
              {include file="buttons/button.tpl" but_role="submit" but_text=__("advanced_saved_lists.move") but_meta="ty-btn ty-btn__secondary"}
            </form>
          {/if}
        </div>
      </div>
    {/foreach}
  </div>
{/if}
