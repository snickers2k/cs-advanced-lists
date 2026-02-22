{if $addons.advanced_saved_lists.show_add_to_list_button != "N"}
  {assign var="asl_target_id" value="asl_picker_`$obj_prefix``$product.product_id`"}
  <a class="ty-btn ty-btn__text cm-dialog-opener cm-dialog-auto-size"
     href="{"saved_lists.picker?product_id=`$product.product_id`"|fn_url}"
     data-ca-target-id="{$asl_target_id}"
     data-ca-dialog-title="{__("advanced_saved_lists.add_to_list")}">
    {__("advanced_saved_lists.add_to_list")}
  </a>
  <div class="hidden" id="{$asl_target_id}"></div>
{/if}
