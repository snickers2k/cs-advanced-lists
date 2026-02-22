<?php
defined('BOOTSTRAP') or die('Access denied');

use Tygh\Registry;
use Tygh\Tygh;

if (AREA !== 'C') {
    return;
}

if ($mode === 'cart' && Registry::get('addons.advanced_saved_lists.enable_in_cart') === 'Y') {
    $auth = Tygh::$app['session']['auth'];
    $list_id = fn_advanced_saved_lists_get_or_create_save_for_later_list_id($auth, CART_LANGUAGE);

    if ($list_id) {
        [$list, $access] = fn_advanced_saved_lists_get_list($list_id, $auth);
        if ($list && $access) {
            $items = fn_advanced_saved_lists_get_items_enriched($list_id, $auth, CART_LANGUAGE);
            $lists = fn_advanced_saved_lists_get_lists($auth, true);

            Tygh::$app['view']->assign('asl_save_for_later_list', $list);
            Tygh::$app['view']->assign('asl_save_for_later_items', $items);
            Tygh::$app['view']->assign('asl_lists', $lists);
        }
    }
}
