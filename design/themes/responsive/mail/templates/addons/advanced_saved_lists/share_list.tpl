<p>{__("advanced_saved_lists.email_body_share_list", ["[list]" => $list.name])}</p>

<p>
  <a href="{$share_url|escape}">{$share_url|escape}</a>
</p>

{if $items}
  <ul>
    {foreach from=$items item="it"}
      <li>
        {$it.product.product|default:$it.product_id|escape} — {$it.amount}x
      </li>
    {/foreach}
  </ul>
{/if}

<p>{__("advanced_saved_lists.email_footer")}</p>
