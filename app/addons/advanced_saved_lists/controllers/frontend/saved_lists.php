<?php
defined('BOOTSTRAP') or die('Access denied');

use Tygh\Registry;
use Tygh\Session;
use Tygh\Tygh;

$auth = Tygh::$app['session']['auth'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirect_url = !empty($_REQUEST['redirect_url']) ? $_REQUEST['redirect_url'] : fn_url('saved_lists.manage');

    if ($mode === 'create_list') {
        $name = $_REQUEST['name'] ?? '';
        $is_public = $_REQUEST['is_public'] ?? 'N';
        [$list_id, $t, $m] = fn_advanced_saved_lists_create_list($name, $is_public, 'list', $auth);
        if ($list_id) {
            fn_set_notification('N', __('notice'), __('advanced_saved_lists.list_created'));
            return [CONTROLLER_STATUS_REDIRECT, "saved_lists.view?list_id=" . (int) $list_id];
        }
        if ($m) {
            fn_set_notification('E', $t ?: __('error'), $m);
        }
        return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
    }

    if ($mode === 'update_list') {
        $list_id = (int) ($_REQUEST['list_id'] ?? 0);
        $data = [
            'name' => $_REQUEST['name'] ?? null,
            'is_public' => $_REQUEST['is_public'] ?? null,
        ];
        if (fn_advanced_saved_lists_update_list($list_id, $data, $auth)) {
            fn_set_notification('N', __('notice'), __('advanced_saved_lists.list_updated'));
        } else {
            fn_set_notification('E', __('error'), __('error_access_denied'));
        }
        return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
    }

    if ($mode === 'delete_list') {
        $list_id = (int) ($_REQUEST['list_id'] ?? 0);
        if (fn_advanced_saved_lists_delete_list($list_id, $auth)) {
            fn_set_notification('N', __('notice'), __('advanced_saved_lists.list_deleted'));
        } else {
            fn_set_notification('E', __('error'), __('error_access_denied'));
        }
        return [CONTROLLER_STATUS_REDIRECT, fn_url('saved_lists.manage')];
    }

    if ($mode === 'add') {
        $list_id = (int) ($_REQUEST['list_id'] ?? 0);
        $product_id = (int) ($_REQUEST['product_id'] ?? 0);
        $amount = (int) ($_REQUEST['amount'] ?? 1);
        $product_options = !empty($_REQUEST['product_options']) && is_array($_REQUEST['product_options']) ? $_REQUEST['product_options'] : [];
        $note = (string) ($_REQUEST['note'] ?? '');

        [$list, $access] = fn_advanced_saved_lists_get_list($list_id, $auth);
        if (!$list || !$access) {
            fn_set_notification('E', __('error'), __('error_access_denied'));
            return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
        }

$exists_id = fn_advanced_saved_lists_item_exists_in_list($list_id, $product_id, $product_options);
if ($exists_id) {
    fn_set_notification('N', __('notice'), __('advanced_saved_lists.already_exists_in_list'));
} else {
    fn_advanced_saved_lists_add_item($list_id, $product_id, $amount, $product_options, $note, true, 'ignore');
    fn_set_notification('N', __('notice'), __('advanced_saved_lists.item_added'));
}

        return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
    }

    if ($mode === 'create_and_add') {
        $name = $_REQUEST['name'] ?? '';
        $is_public = $_REQUEST['is_public'] ?? 'N';
        [$list_id] = fn_advanced_saved_lists_create_list($name, $is_public, 'list', $auth);

        if (!$list_id) {
            fn_set_notification('E', __('error'), __('error_required_fields'));
            return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
        }

        $product_id = (int) ($_REQUEST['product_id'] ?? 0);
        $amount = (int) ($_REQUEST['amount'] ?? 1);
        $product_options = !empty($_REQUEST['product_options']) && is_array($_REQUEST['product_options']) ? $_REQUEST['product_options'] : [];

$exists_id = fn_advanced_saved_lists_item_exists_in_list((int) $list_id, $product_id, $product_options);
if ($exists_id) {
    fn_set_notification('N', __('notice'), __('advanced_saved_lists.already_exists_in_list'));
} else {
    fn_advanced_saved_lists_add_item((int) $list_id, $product_id, $amount, $product_options, '', true, 'ignore');
    fn_set_notification('N', __('notice'), __('advanced_saved_lists.item_added'));
}

        return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
    }

    if ($mode === 'remove_item') {
        $item_id = (int) ($_REQUEST['item_id'] ?? 0);
        if (fn_advanced_saved_lists_remove_item($item_id, $auth)) {
            fn_set_notification('N', __('notice'), __('advanced_saved_lists.item_removed'));
        } else {
            fn_set_notification('E', __('error'), __('error_access_denied'));
        }
        return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
    }

    if ($mode === 'update_amount') {
        $item_id = (int) ($_REQUEST['item_id'] ?? 0);
        $amount = (int) ($_REQUEST['amount'] ?? 1);
        if (fn_advanced_saved_lists_update_item_amount($item_id, $amount, $auth)) {
            fn_set_notification('N', __('notice'), __('advanced_saved_lists.item_updated'));
        } else {
            fn_set_notification('E', __('error'), __('error_access_denied'));
        }
        return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
    }

    if ($mode === 'move_item') {
        $item_id = (int) ($_REQUEST['item_id'] ?? 0);
        $to_list_id = (int) ($_REQUEST['to_list_id'] ?? 0);
// Prevent duplicates when moving between lists
$item_row = db_get_row("SELECT * FROM ?:asl_list_items WHERE item_id = ?i", $item_id);
if ($item_row) {
    $opts = fn_advanced_saved_lists_options_from_json($item_row['product_options']);
    $exists_id = fn_advanced_saved_lists_item_exists_in_list($to_list_id, (int) $item_row['product_id'], $opts);
    if ($exists_id) {
        fn_set_notification('N', __('notice'), __('advanced_saved_lists.already_exists_in_list'));
        return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
    }
}

$new_id = fn_advanced_saved_lists_move_item($item_id, $to_list_id, $auth);
if ($new_id) {
    fn_set_notification('N', __('notice'), __('advanced_saved_lists.item_moved'));
        } else {
            fn_set_notification('E', __('error'), __('error_access_denied'));
        }
        return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
    }

    if ($mode === 'move_from_cart') {
        if (Registry::get('addons.advanced_saved_lists.enable_in_cart') !== 'Y') {
            return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
        }

        $cart_id = (string) ($_REQUEST['cart_id'] ?? '');
        $cart = &Tygh::$app['session']['cart'];

        if (empty($cart['products'][$cart_id])) {
            return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
        }

        $cp = $cart['products'][$cart_id];
        $list_id = fn_advanced_saved_lists_get_or_create_save_for_later_list_id($auth, CART_LANGUAGE);
        if (!$list_id) {
            fn_set_notification('E', __('error'), __('error_access_denied'));
            return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
        }

$opts = !empty($cp['product_options']) ? (array) $cp['product_options'] : [];
$exists_id = fn_advanced_saved_lists_item_exists_in_list((int) $list_id, (int) $cp['product_id'], $opts);
if ($exists_id) {
    fn_set_notification('N', __('notice'), __('advanced_saved_lists.already_exists_in_save_for_later'));
    return [CONTROLLER_STATUS_REDIRECT, fn_url('checkout.cart')];
}

fn_advanced_saved_lists_add_item(
    (int) $list_id,
    (int) $cp['product_id'],
    (int) ($cp['amount'] ?? 1),
    $opts,
    '',
    true,
    'ignore'
);

fn_delete_cart_product($cart, $cart_id);
        fn_save_cart_content($cart, $auth['user_id']);
        fn_calculate_cart_content($cart, $auth, 'S', true, 'F', true);

        fn_set_notification('N', __('notice'), __('advanced_saved_lists.moved_to_save_for_later'));
        return [CONTROLLER_STATUS_REDIRECT, fn_url('checkout.cart')];
    }

    if ($mode === 'move_to_cart') {
        $item_id = (int) ($_REQUEST['item_id'] ?? 0);

        $item = db_get_row("SELECT i.*, l.* FROM ?:asl_list_items i INNER JOIN ?:asl_lists l ON l.list_id = i.list_id WHERE i.item_id = ?i", $item_id);
        if (!$item || !fn_advanced_saved_lists_check_list_access($item, $auth)) {
            fn_set_notification('E', __('error'), __('error_access_denied'));
            return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
        }

        $cart = &Tygh::$app['session']['cart'];

        $product_data = [
            (int) $item['product_id'] => [
                'amount' => (int) $item['amount'],
                'product_options' => fn_advanced_saved_lists_options_from_json($item['product_options']),
            ]
        ];

$opts = fn_advanced_saved_lists_options_from_json($item['product_options']);
if (fn_advanced_saved_lists_cart_has_product($cart, (int) $item['product_id'], $opts)) {
    fn_set_notification('N', __('notice'), __('advanced_saved_lists.already_in_cart'));
    return [CONTROLLER_STATUS_REDIRECT, fn_url('checkout.cart')];
}

fn_add_product_to_cart($product_data, $cart, $auth);
fn_save_cart_content($cart, $auth['user_id']);
        fn_calculate_cart_content($cart, $auth, 'S', true, 'F', true);

        // Remove from list after successful add.
        db_query("DELETE FROM ?:asl_list_items WHERE item_id = ?i", $item_id);

        fn_set_notification('N', __('notice'), __('advanced_saved_lists.moved_to_cart'));
        return [CONTROLLER_STATUS_REDIRECT, fn_url('checkout.cart')];
    }

    if ($mode === 'share_email') {
        $list_id = (int) ($_REQUEST['list_id'] ?? 0);
        $email = (string) ($_REQUEST['email'] ?? '');
        if (fn_advanced_saved_lists_share_list_by_email($list_id, $email, $auth, CART_LANGUAGE)) {
            fn_set_notification('N', __('notice'), __('advanced_saved_lists.shared'));
        } else {
            fn_set_notification('E', __('error'), __('advanced_saved_lists.share_failed'));
        }
        return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
    }

    return [CONTROLLER_STATUS_REDIRECT, $redirect_url];
}

// GET
if ($mode === 'manage') {
    // Ensure Save for later exists when cart integration is enabled.
    if (Registry::get('addons.advanced_saved_lists.enable_in_cart') === 'Y') {
        fn_advanced_saved_lists_get_or_create_save_for_later_list_id($auth, CART_LANGUAGE);
    }

    $lists = fn_advanced_saved_lists_get_lists($auth, true);

    Tygh::$app['view']->assign('asl_lists', $lists);
    Tygh::$app['view']->assign('asl_allow_public', fn_advanced_saved_lists_allow_public_lists() ? 'Y' : 'N');
    Tygh::$app['view']->assign('asl_allow_guest', fn_advanced_saved_lists_allow_guest_lists() ? 'Y' : 'N');

    return [CONTROLLER_STATUS_OK];
}

if ($mode === 'view') {
    $list_id = (int) ($_REQUEST['list_id'] ?? 0);
    $hash = (string) ($_REQUEST['hash'] ?? '');

    [$list, $access] = fn_advanced_saved_lists_get_list($list_id, $auth, $hash);
    if (!$list || !$access) {
        return [CONTROLLER_STATUS_DENIED];
    }

    $items = fn_advanced_saved_lists_get_items_enriched($list_id, $auth, CART_LANGUAGE);
    $lists = fn_advanced_saved_lists_get_lists($auth, true);

    $share_url = fn_url("saved_lists.view?list_id=" . (int) $list_id . "&hash=" . urlencode($list['share_hash']), 'C', 'current');

    Tygh::$app['view']->assign('asl_list', $list);
    Tygh::$app['view']->assign('asl_items', $items);
    Tygh::$app['view']->assign('asl_lists', $lists);
    Tygh::$app['view']->assign('asl_share_url', $share_url);

    return [CONTROLLER_STATUS_OK];
}

if ($mode === 'picker') {
    // Small dialog to choose/create list and add a product.
    $product_id = (int) ($_REQUEST['product_id'] ?? 0);
    $amount = (int) ($_REQUEST['amount'] ?? 1);
    $product_options = !empty($_REQUEST['product_options']) && is_array($_REQUEST['product_options']) ? $_REQUEST['product_options'] : [];
    $lists = fn_advanced_saved_lists_get_lists($auth, true);

    Tygh::$app['view']->assign('asl_lists', $lists);
    Tygh::$app['view']->assign('asl_product_id', $product_id);
    Tygh::$app['view']->assign('asl_amount', $amount);
    Tygh::$app['view']->assign('asl_product_options', $product_options);

    Tygh::$app['view']->display('addons/advanced_saved_lists/views/saved_lists/picker.tpl');
    exit;
}

return [CONTROLLER_STATUS_REDIRECT, 'saved_lists.manage'];
