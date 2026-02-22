{** block-description:advanced_saved_lists_manage **}

{capture name="mainbox"}
<div class="ty-asl">
  <h1 class="ty-mainbox-title">{__("advanced_saved_lists.my_lists")}</h1>

  <div class="ty-asl__create ty-well well">
    <form action="{""|fn_url}" method="post" name="asl_create_list_form" class="cm-ajax">
      <input type="hidden" name="dispatch" value="saved_lists.create_list" />
      <input type="hidden" name="redirect_url" value="{"saved_lists.manage"|fn_url}" />

      <div class="ty-control-group">
        <label class="ty-control-group__label" for="asl_list_name">{__("advanced_saved_lists.list_name")}</label>
        <input type="text" id="asl_list_name" name="name" value="" class="ty-input-text" maxlength="255" />
      </div>

      {if $asl_allow_public == "Y"}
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
        {include file="buttons/button.tpl" but_role="submit" but_text=__("advanced_saved_lists.create_list") but_name="submit"}
      </div>
    </form>
  </div>

  {if $asl_lists}
    <div class="ty-asl__lists">
      {foreach from=$asl_lists item="l"}
        <div class="ty-asl__list ty-well well">
          <div class="ty-asl__list-head">
            <div class="ty-asl__list-title">
              <a href="{"saved_lists.view?list_id=`$l.list_id`"|fn_url}">{$l.name|escape}</a>
              {if $l.type == "save_for_later"}
                <span class="ty-label">{__("advanced_saved_lists.save_for_later")}</span>
              {/if}
            </div>
            <div class="ty-asl__list-meta">
              <span class="ty-muted">{$l.items_count} {__("advanced_saved_lists.items")}</span>
              {if $l.type != "save_for_later"}
                {if $l.is_public == "Y"}
                  <span class="ty-label">{__("advanced_saved_lists.public")}</span>
                {else}
                  <span class="ty-label">{__("advanced_saved_lists.private")}</span>
                {/if}
              {/if}
            </div>
          </div>

          <div class="ty-asl__list-actions">
            <a class="ty-btn ty-btn__secondary" href="{"saved_lists.view?list_id=`$l.list_id`"|fn_url}">{__("view")}</a>

            <a class="ty-btn ty-btn__tertiary cm-dialog-opener"
               data-ca-target-id="asl_rename_{$l.list_id}"
               data-ca-dialog-title="{__("advanced_saved_lists.rename_list")}">
              {__("edit")}
            </a>

            {if $l.type != "save_for_later"}
              <form action="{""|fn_url}" method="post" class="cm-ajax inline">
                <input type="hidden" name="dispatch" value="saved_lists.delete_list" />
                <input type="hidden" name="list_id" value="{$l.list_id}" />
                <input type="hidden" name="redirect_url" value="{"saved_lists.manage"|fn_url}" />
                {include file="buttons/button.tpl" but_role="submit" but_text=__("delete") but_meta="ty-btn ty-btn__text"}
              </form>
            {else}
              <form action="{""|fn_url}" method="post" class="cm-ajax inline">
                <input type="hidden" name="dispatch" value="saved_lists.delete_list" />
                <input type="hidden" name="list_id" value="{$l.list_id}" />
                <input type="hidden" name="redirect_url" value="{"saved_lists.manage"|fn_url}" />
                {include file="buttons/button.tpl" but_role="submit" but_text=__("advanced_saved_lists.clear") but_meta="ty-btn ty-btn__text"}
              </form>
            {/if}
          </div>

          <div class="hidden" title="{__("advanced_saved_lists.rename_list")}" id="asl_rename_{$l.list_id}">
            <form action="{""|fn_url}" method="post" name="asl_update_list_form_{$l.list_id}" class="cm-ajax">
              <input type="hidden" name="dispatch" value="saved_lists.update_list" />
              <input type="hidden" name="list_id" value="{$l.list_id}" />
              <input type="hidden" name="redirect_url" value="{"saved_lists.manage"|fn_url}" />

              <div class="ty-control-group">
                <label class="ty-control-group__label">{__("advanced_saved_lists.list_name")}</label>
                <input type="text" name="name" value="{$l.name|escape}" class="ty-input-text" maxlength="255" />
              </div>

              {if $asl_allow_public == "Y" && $l.type != "save_for_later"}
              <div class="ty-control-group">
                <label class="ty-control-group__label">{__("advanced_saved_lists.privacy")}</label>
                <label class="ty-radio">
                  <input type="radio" name="is_public" value="N" {if $l.is_public != "Y"}checked="checked"{/if} /> {__("advanced_saved_lists.private")}
                </label>
                <label class="ty-radio">
                  <input type="radio" name="is_public" value="Y" {if $l.is_public == "Y"}checked="checked"{/if} /> {__("advanced_saved_lists.public")}
                </label>
              </div>
              {/if}

              <div class="buttons-container">
                {include file="buttons/button.tpl" but_role="submit" but_text=__("save")}
              </div>
            </form>
          </div>

        </div>
      {/foreach}
    </div>
  {else}
    <p class="ty-no-items">{__("no_data")}</p>
  {/if}
</div>
{/capture}

{include file="common/mainbox.tpl" title=__("advanced_saved_lists.my_lists") content=$smarty.capture.mainbox}
