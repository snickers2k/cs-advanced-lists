{if $addons.advanced_saved_lists.enable_in_cart == "Y"}
  <form action="{""|fn_url}" method="post" class="cm-ajax cm-ajax-full-render inline">
    <input type="hidden" name="dispatch" value="saved_lists.move_from_cart" />
    <input type="hidden" name="cart_id" value="{$key}" />
    <input type="hidden" name="redirect_url" value="{$config.current_url|escape}" />
    <input type="hidden" name="result_ids" value="checkout_cart,cart_status*,checkout_totals" />
    {include file="buttons/button.tpl" but_role="submit" but_text=__("advanced_saved_lists.save_for_later_action") but_meta="ty-btn ty-btn__text"}
  </form>
{/if}
