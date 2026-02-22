<?php
/**
 * Advanced Saved Lists - data layer + hooks.
 */
defined('BOOTSTRAP') or die('Access denied');

use Tygh\Registry;
use Tygh\Session;
use Tygh\Tygh;

/**
 * Install: create tables.
 */
function fn_advanced_saved_lists_install()
{
    db_query("CREATE TABLE IF NOT EXISTS ?:asl_lists (
        list_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        company_id INT UNSIGNED NOT NULL DEFAULT 0,
        storefront_id INT UNSIGNED NOT NULL DEFAULT 0,
        owner_type CHAR(1) NOT NULL DEFAULT 'S', /* U=user_id, G=guest_token, S=session_id */
        owner_id VARCHAR(64) NOT NULL DEFAULT '',
        user_id INT UNSIGNED NOT NULL DEFAULT 0,
        type VARCHAR(32) NOT NULL DEFAULT 'list', /* list|save_for_later */
        name VARCHAR(255) NOT NULL DEFAULT '',
        is_public CHAR(1) NOT NULL DEFAULT 'N',
        share_hash VARCHAR(64) NOT NULL DEFAULT '',
        status CHAR(1) NOT NULL DEFAULT 'A',
        position INT UNSIGNED NOT NULL DEFAULT 0,
        timestamp INT UNSIGNED NOT NULL DEFAULT 0,
        updated_timestamp INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (list_id),
        KEY owner (company_id, storefront_id, owner_type, owner_id),
        KEY user_id (user_id),
        KEY type (type),
        KEY share_hash (share_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    db_query("CREATE TABLE IF NOT EXISTS ?:asl_list_items (
        item_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        list_id INT UNSIGNED NOT NULL,
        product_id INT UNSIGNED NOT NULL,
        product_options MEDIUMTEXT NULL,
        amount INT UNSIGNED NOT NULL DEFAULT 1,
        note VARCHAR(255) NOT NULL DEFAULT '',
        stored_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        stored_currency VARCHAR(32) NOT NULL DEFAULT '',
        extra_hash CHAR(32) NOT NULL DEFAULT '',
        timestamp INT UNSIGNED NOT NULL DEFAULT 0,
        updated_timestamp INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (item_id),
        UNIQUE KEY uniq_item (list_id, extra_hash),
        KEY list_id (list_id),
        KEY product_id (product_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function fn_advanced_saved_lists_uninstall()
{
    db_query("DROP TABLE IF EXISTS ?:asl_list_items");
    db_query("DROP TABLE IF EXISTS ?:asl_lists");
}

/**
 * Hook: merge guest lists into user lists on login.
 *
 * Hook signature (from fn_login_user): fn_set_hook('login_user_post', $user_id, $cu_id, $udata, $auth, $condition, $result)
 */
function fn_advanced_saved_lists_login_user_post($user_id, $cu_id, $udata, &$auth, $condition, $result)
{
    if (empty($user_id) || !is_numeric($user_id)) {
        return;
    }

    $company_id = fn_advanced_saved_lists_get_company_id();
    $storefront_id = fn_advanced_saved_lists_get_storefront_id();

    $targets = [];
    // $cu_id is typically the current anonymous customer unique ID.
    if (!empty($cu_id)) {
        $targets[] = ['G', (string) $cu_id];
    }
    // Session id as fallback.
    $targets[] = ['S', (string) Session::getId()];

    foreach ($targets as $t) {
        [$owner_type, $owner_id] = $t;

        $list_ids = db_get_fields(
            "SELECT list_id FROM ?:asl_lists WHERE company_id = ?i AND storefront_id = ?i AND owner_type = ?s AND owner_id = ?s",
            $company_id,
            $storefront_id,
            $owner_type,
            $owner_id
        );

        if (!$list_ids) {
            continue;
        }

        foreach ($list_ids as $list_id) {
            fn_advanced_saved_lists_reassign_list_to_user((int) $list_id, (int) $user_id, $company_id, $storefront_id);
        }
    }

    // Ensure save-for-later list exists for the user.
    fn_advanced_saved_lists_get_or_create_save_for_later_list_id($auth, CART_LANGUAGE);
}

function fn_advanced_saved_lists_get_company_id()
{
    $company_id = (int) Registry::get('runtime.company_id');
    return $company_id > 0 ? $company_id : 0;
}

function fn_advanced_saved_lists_get_storefront_id()
{
    $storefront_id = (int) Registry::get('runtime.storefront_id');
    return $storefront_id > 0 ? $storefront_id : 0;
}

function fn_advanced_saved_lists_get_owner()
{
    $auth = Tygh::$app['session']['auth'];

    if (!empty($auth['user_id'])) {
        return ['U', (string) (int) $auth['user_id'], (int) $auth['user_id']];
    }

    // Prefer CS-Cart's unique customer id if present.
    if (!empty($auth['this_user_id'])) {
        return ['G', (string) $auth['this_user_id'], 0];
    }

    return ['S', (string) Session::getId(), 0];
}

function fn_advanced_saved_lists_owner_condition_sql($company_id, $storefront_id, $owner_type, $owner_id)
{
    return db_quote(" company_id = ?i AND storefront_id = ?i AND owner_type = ?s AND owner_id = ?s ", $company_id, $storefront_id, $owner_type, $owner_id);
}

function fn_advanced_saved_lists_get_max_lists_per_user()
{
    $v = (int) Registry::get('addons.advanced_saved_lists.max_lists_per_user');
    return $v > 0 ? $v : 20;
}

function fn_advanced_saved_lists_allow_guest_lists()
{
    return Registry::get('addons.advanced_saved_lists.allow_guest_lists') === 'Y';
}

function fn_advanced_saved_lists_allow_public_lists()
{
    return Registry::get('addons.advanced_saved_lists.allow_public_lists') === 'Y';
}

function fn_advanced_saved_lists_allow_email_sharing()
{
    return Registry::get('addons.advanced_saved_lists.allow_email_sharing') === 'Y';
}

function fn_advanced_saved_lists_generate_share_hash()
{
    return bin2hex(random_bytes(16));
}

function fn_advanced_saved_lists_normalize_options($options)
{
    if (empty($options) || !is_array($options)) {
        return [];
    }
    ksort($options);
    foreach ($options as $k => $v) {
        if (is_array($v)) {
            $options[$k] = fn_advanced_saved_lists_normalize_options($v);
        }
    }
    return $options;
}

function fn_advanced_saved_lists_options_to_json($options)
{
    $options = fn_advanced_saved_lists_normalize_options($options);
    return json_encode($options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function fn_advanced_saved_lists_options_from_json($json)
{
    if ($json === null || $json === '') {
        return [];
    }
    $decoded = json_decode($json, true);
    return is_array($decoded) ? $decoded : [];
}

function fn_advanced_saved_lists_format_options_for_display($product_options, $lang_code = CART_LANGUAGE)
{
    $product_options = (array) $product_options;
    if (!$product_options) {
        return [];
    }

    $opt_ids = [];
    $variant_ids = [];

    foreach ($product_options as $opt_id => $val) {
        $opt_id = (int) $opt_id;
        if ($opt_id <= 0) {
            continue;
        }
        $opt_ids[] = $opt_id;

        if (is_array($val)) {
            foreach ($val as $v) {
                if (is_numeric($v)) {
                    $variant_ids[] = (int) $v;
                }
            }
        } else {
            if (is_numeric($val)) {
                $variant_ids[] = (int) $val;
            }
        }
    }

    $opt_names = [];
    if ($opt_ids) {
        $opt_names = db_get_hash_single_array(
            "SELECT option_id, option_name FROM ?:product_options_descriptions WHERE option_id IN (?n) AND lang_code = ?s",
            ['option_id', 'option_name'],
            $opt_ids,
            $lang_code
        );
    }

    $variant_names = [];
    if ($variant_ids) {
        $variant_names = db_get_hash_single_array(
            "SELECT variant_id, variant_name FROM ?:product_option_variants_descriptions WHERE variant_id IN (?n) AND lang_code = ?s",
            ['variant_id', 'variant_name'],
            $variant_ids,
            $lang_code
        );
    }

    $out = [];
    foreach ($product_options as $opt_id => $val) {
        $opt_id_int = (int) $opt_id;
        $name = !empty($opt_names[$opt_id_int]) ? $opt_names[$opt_id_int] : ('#' . $opt_id_int);

        if (is_array($val)) {
            $vals = [];
            foreach ($val as $v) {
                if (is_numeric($v)) {
                    $v_int = (int) $v;
                    $vals[] = !empty($variant_names[$v_int]) ? $variant_names[$v_int] : (string) $v_int;
                } else {
                    $vals[] = (string) $v;
                }
            }
            $value = implode(', ', $vals);
        } else {
            if (is_numeric($val)) {
                $v_int = (int) $val;
                $value = !empty($variant_names[$v_int]) ? $variant_names[$v_int] : (string) $v_int;
            } else {
                $value = (string) $val;
            }
        }

        $out[] = [
            'option_id' => $opt_id_int,
            'name' => $name,
            'value' => $value,
        ];
    }

    return $out;
}

function fn_advanced_saved_lists_build_options_combination_string($product_options)
{
    $product_options = (array) $product_options;
    if (!$product_options) {
        return '';
    }

    $pairs = [];
    ksort($product_options);
    foreach ($product_options as $opt_id => $val) {
        $opt_id_int = (int) $opt_id;
        if ($opt_id_int <= 0) {
            continue;
        }
        if (is_array($val)) {
            $vals = $val;
            sort($vals);
            foreach ($vals as $v) {
                $pairs[] = $opt_id_int;
                $pairs[] = is_numeric($v) ? (int) $v : (string) $v;
            }
        } else {
            $pairs[] = $opt_id_int;
            $pairs[] = is_numeric($val) ? (int) $val : (string) $val;
        }
    }

    return implode('_', array_map('strval', $pairs));
}

function fn_advanced_saved_lists_get_options_inventory_amount($product_id, $product_options)
{
    static $columns = null;
    if ($columns === null) {
        $columns = [];
        $cols = db_get_array("SHOW COLUMNS FROM ?:product_options_inventory");
        foreach ($cols as $c) {
            $columns[$c['Field']] = true;
        }
    }

    $combination = fn_advanced_saved_lists_build_options_combination_string($product_options);
    if ($combination === '') {
        return null;
    }

    $amount = null;

    if (!empty($columns['combination_hash'])) {
        $hash = md5($combination);
        $amount = db_get_field(
            "SELECT amount FROM ?:product_options_inventory WHERE product_id = ?i AND combination_hash = ?s",
            (int) $product_id,
            (string) $hash
        );
    }

    if ($amount === null && !empty($columns['combination'])) {
        $amount = db_get_field(
            "SELECT amount FROM ?:product_options_inventory WHERE product_id = ?i AND combination = ?s",
            (int) $product_id,
            (string) $combination
        );
    }

    if ($amount === null) {
        return null;
    }

    return (int) $amount;
}

function fn_advanced_saved_lists_make_extra_hash($product_id, $product_options)
{
    $payload = (string) (int) $product_id . ':' . fn_advanced_saved_lists_options_to_json($product_options);
    return md5($payload);
}


function fn_advanced_saved_lists_item_exists_in_list($list_id, $product_id, $product_options = [])
{
    $extra_hash = fn_advanced_saved_lists_make_extra_hash((int) $product_id, (array) $product_options);
    $item_id = db_get_field("SELECT item_id FROM ?:asl_list_items WHERE list_id = ?i AND extra_hash = ?s", (int) $list_id, (string) $extra_hash);
    return $item_id ? (int) $item_id : 0;
}

function fn_advanced_saved_lists_cart_has_product($cart, $product_id, $product_options = [])
{
    if (empty($cart['products']) || !is_array($cart['products'])) {
        return false;
    }
    $target_hash = fn_advanced_saved_lists_make_extra_hash((int) $product_id, (array) $product_options);
    foreach ($cart['products'] as $cid => $cp) {
        if (empty($cp['product_id']) || (int) $cp['product_id'] !== (int) $product_id) {
            continue;
        }
        $opts = !empty($cp['product_options']) ? (array) $cp['product_options'] : [];
        $h = fn_advanced_saved_lists_make_extra_hash((int) $product_id, $opts);
        if (hash_equals($target_hash, $h)) {
            return true;
        }
    }
    return false;
}

function fn_advanced_saved_lists_reassign_list_to_user($list_id, $user_id, $company_id, $storefront_id)
{
    $list = db_get_row("SELECT * FROM ?:asl_lists WHERE list_id = ?i", $list_id);
    if (empty($list)) {
        return;
    }

    // If list already belongs to this user, skip.
    if ((int) $list['user_id'] === (int) $user_id && $list['owner_type'] === 'U') {
        return;
    }

    // Find an existing list with the same name+type for the user (merge).
    $existing_id = db_get_field(
        "SELECT list_id FROM ?:asl_lists WHERE company_id = ?i AND storefront_id = ?i AND owner_type = 'U' AND owner_id = ?s AND type = ?s AND name = ?s LIMIT 1",
        $company_id,
        $storefront_id,
        (string) $user_id,
        $list['type'],
        $list['name']
    );

    if ($existing_id) {
        // Merge items.
        $items = db_get_array("SELECT * FROM ?:asl_list_items WHERE list_id = ?i", $list_id);
        foreach ($items as $item) {
            fn_advanced_saved_lists_add_item((int) $existing_id, (int) $item['product_id'], (int) $item['amount'], fn_advanced_saved_lists_options_from_json($item['product_options']), $item['note'], true);
        }
        // Delete old list + items.
        db_query("DELETE FROM ?:asl_list_items WHERE list_id = ?i", $list_id);
        db_query("DELETE FROM ?:asl_lists WHERE list_id = ?i", $list_id);
        return;
    }

    // Reassign list.
    db_query(
        "UPDATE ?:asl_lists SET owner_type = 'U', owner_id = ?s, user_id = ?i, updated_timestamp = ?i WHERE list_id = ?i",
        (string) $user_id,
        (int) $user_id,
        time(),
        (int) $list_id
    );
}

function fn_advanced_saved_lists_get_or_create_save_for_later_list_id($auth = null, $lang_code = CART_LANGUAGE)
{
    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }

    if (!empty($auth['user_id'])) {
        $owner_type = 'U';
        $owner_id = (string) (int) $auth['user_id'];
        $user_id = (int) $auth['user_id'];
    } else {
        if (!fn_advanced_saved_lists_allow_guest_lists()) {
            return 0;
        }
        if (!empty($auth['this_user_id'])) {
            $owner_type = 'G';
            $owner_id = (string) $auth['this_user_id'];
        } else {
            $owner_type = 'S';
            $owner_id = (string) Session::getId();
        }
        $user_id = 0;
    }

    $company_id = fn_advanced_saved_lists_get_company_id();
    $storefront_id = fn_advanced_saved_lists_get_storefront_id();

    $list_id = db_get_field(
        "SELECT list_id FROM ?:asl_lists WHERE company_id = ?i AND storefront_id = ?i AND owner_type = ?s AND owner_id = ?s AND type = 'save_for_later' LIMIT 1",
        $company_id,
        $storefront_id,
        $owner_type,
        $owner_id
    );

    if ($list_id) {
        return (int) $list_id;
    }

    $name = (string) Registry::get('addons.advanced_saved_lists.save_for_later_list_name');
    if ($name === '') {
        $name = 'Save for later';
    }

    $share_hash = fn_advanced_saved_lists_generate_share_hash();

    $list_id = db_query("INSERT INTO ?:asl_lists ?e", [
        'company_id' => $company_id,
        'storefront_id' => $storefront_id,
        'owner_type' => $owner_type,
        'owner_id' => $owner_id,
        'user_id' => $user_id,
        'type' => 'save_for_later',
        'name' => $name,
        'is_public' => 'N',
        'share_hash' => $share_hash,
        'status' => 'A',
        'position' => 0,
        'timestamp' => time(),
        'updated_timestamp' => time(),
    ]);

    return (int) $list_id;
}

function fn_advanced_saved_lists_get_lists($auth = null, $include_special = true)
{
    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }

    $company_id = fn_advanced_saved_lists_get_company_id();
    $storefront_id = fn_advanced_saved_lists_get_storefront_id();

    if (!empty($auth['user_id'])) {
        $owner_type = 'U';
        $owner_id = (string) (int) $auth['user_id'];
    } else {
        if (!fn_advanced_saved_lists_allow_guest_lists()) {
            return [];
        }
        if (!empty($auth['this_user_id'])) {
            $owner_type = 'G';
            $owner_id = (string) $auth['this_user_id'];
        } else {
            $owner_type = 'S';
            $owner_id = (string) Session::getId();
        }
    }

    $cond = fn_advanced_saved_lists_owner_condition_sql($company_id, $storefront_id, $owner_type, $owner_id);

    if (!$include_special) {
        $cond .= db_quote(" AND type = 'list' ");
    }

    $lists = db_get_array("SELECT * FROM ?:asl_lists WHERE $cond ORDER BY type = 'save_for_later' DESC, position ASC, name ASC");

    // Attach counts.
    foreach ($lists as &$l) {
        $l['items_count'] = (int) db_get_field("SELECT COUNT(*) FROM ?:asl_list_items WHERE list_id = ?i", $l['list_id']);
    }
    unset($l);

    return $lists;
}

function fn_advanced_saved_lists_create_list($name, $is_public = 'N', $type = 'list', $auth = null)
{
    $name = trim((string) $name);
    if ($name === '') {
        return [false, __('error'), __('error_required_fields')];
    }

    if ($type === 'save_for_later') {
        $is_public = 'N';
    }

    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }

    if (empty($auth['user_id']) && !fn_advanced_saved_lists_allow_guest_lists()) {
        return [false, __('error'), __('error_access_denied')];
    }

    $max_lists = fn_advanced_saved_lists_get_max_lists_per_user();
    $lists = fn_advanced_saved_lists_get_lists($auth, true);
    $regular_count = 0;
    foreach ($lists as $l) {
        if ($l['type'] === 'list') {
            $regular_count++;
        }
    }
    if ($type === 'list' && $regular_count >= $max_lists) {
        return [false, __('notice'), __('advanced_saved_lists.max_lists_reached')];
    }

    if (!fn_advanced_saved_lists_allow_public_lists()) {
        $is_public = 'N';
    }

    $company_id = fn_advanced_saved_lists_get_company_id();
    $storefront_id = fn_advanced_saved_lists_get_storefront_id();

    if (!empty($auth['user_id'])) {
        $owner_type = 'U';
        $owner_id = (string) (int) $auth['user_id'];
        $user_id = (int) $auth['user_id'];
    } else {
        if (!empty($auth['this_user_id'])) {
            $owner_type = 'G';
            $owner_id = (string) $auth['this_user_id'];
        } else {
            $owner_type = 'S';
            $owner_id = (string) Session::getId();
        }
        $user_id = 0;
    }

    $share_hash = fn_advanced_saved_lists_generate_share_hash();

    $list_id = db_query("INSERT INTO ?:asl_lists ?e", [
        'company_id' => $company_id,
        'storefront_id' => $storefront_id,
        'owner_type' => $owner_type,
        'owner_id' => $owner_id,
        'user_id' => $user_id,
        'type' => $type,
        'name' => $name,
        'is_public' => ($is_public === 'Y' ? 'Y' : 'N'),
        'share_hash' => $share_hash,
        'status' => 'A',
        'position' => 0,
        'timestamp' => time(),
        'updated_timestamp' => time(),
    ]);

    return [(int) $list_id, '', ''];
}

function fn_advanced_saved_lists_get_list($list_id, $auth = null, $share_hash = '')
{
    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }

    $list = db_get_row("SELECT * FROM ?:asl_lists WHERE list_id = ?i", (int) $list_id);
    if (!$list) {
        return [null, false];
    }

    $has_access = fn_advanced_saved_lists_check_list_access($list, $auth, $share_hash);
    return [$list, $has_access];
}

function fn_advanced_saved_lists_check_list_access($list, $auth, $share_hash = '')
{
    if (empty($list)) {
        return false;
    }

    // Public list can be viewed by anyone if allowed (share_hash recommended).
    if ($list['is_public'] === 'Y' && fn_advanced_saved_lists_allow_public_lists()) {
        // If share_hash is present, require it to match.
        if (!empty($share_hash)) {
            return hash_equals((string) $list['share_hash'], (string) $share_hash);
        }
        // If no hash provided, allow only if customer owns the list.
        // (Security-friendly default: avoid enumeration of list_id.)
    }

    // Owner check.
    $company_id = fn_advanced_saved_lists_get_company_id();
    $storefront_id = fn_advanced_saved_lists_get_storefront_id();

    if ($list['company_id'] != $company_id || $list['storefront_id'] != $storefront_id) {
        return false;
    }

    if (!empty($auth['user_id']) && $list['owner_type'] === 'U' && (int) $list['user_id'] === (int) $auth['user_id']) {
        return true;
    }

    if (empty($auth['user_id'])) {
        if (!fn_advanced_saved_lists_allow_guest_lists()) {
            return false;
        }
        if (!empty($auth['this_user_id']) && $list['owner_type'] === 'G' && (string) $list['owner_id'] === (string) $auth['this_user_id']) {
            return true;
        }
        if ($list['owner_type'] === 'S' && (string) $list['owner_id'] === (string) Session::getId()) {
            return true;
        }
    }

    // Public with correct token
    if ($list['is_public'] === 'Y' && fn_advanced_saved_lists_allow_public_lists() && !empty($share_hash)) {
        return hash_equals((string) $list['share_hash'], (string) $share_hash);
    }

    return false;
}

function fn_advanced_saved_lists_update_list($list_id, $data, $auth = null)
{
    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }

    [$list, $access] = fn_advanced_saved_lists_get_list($list_id, $auth);
    if (!$list || !$access) {
        return false;
    }

    $update = [];
    if (isset($data['name'])) {
        $name = trim((string) $data['name']);
        if ($name !== '') {
            $update['name'] = $name;
        }
    }
    if (isset($data['is_public']) && $list['type'] !== 'save_for_later') {
        $update['is_public'] = (fn_advanced_saved_lists_allow_public_lists() && $data['is_public'] === 'Y') ? 'Y' : 'N';
    }

    if (!$update) {
        return true;
    }

    $update['updated_timestamp'] = time();
    db_query("UPDATE ?:asl_lists SET ?u WHERE list_id = ?i", $update, (int) $list_id);
    return true;
}

function fn_advanced_saved_lists_delete_list($list_id, $auth = null)
{
    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }

    [$list, $access] = fn_advanced_saved_lists_get_list($list_id, $auth);
    if (!$list || !$access) {
        return false;
    }

    // Don't allow deleting the special list; just clear it.
    if ($list['type'] === 'save_for_later') {
        db_query("DELETE FROM ?:asl_list_items WHERE list_id = ?i", (int) $list_id);
        return true;
    }

    db_query("DELETE FROM ?:asl_list_items WHERE list_id = ?i", (int) $list_id);
    db_query("DELETE FROM ?:asl_lists WHERE list_id = ?i", (int) $list_id);
    return true;
}

function fn_advanced_saved_lists_add_item($list_id, $product_id, $amount, $product_options = [], $note = '', $silent = false, $duplicate_mode = 'increment')
{
    $amount = (int) $amount;
    if ($amount <= 0) {
        $amount = 1;
    }

    $product_id = (int) $product_id;
    $list_id = (int) $list_id;

    $options_json = fn_advanced_saved_lists_options_to_json((array) $product_options);
    $extra_hash = fn_advanced_saved_lists_make_extra_hash($product_id, (array) $product_options);

    // Get current price snapshot.
    $auth = Tygh::$app['session']['auth'];
    $product_data = fn_get_product_data($product_id, $auth, CART_LANGUAGE);

    $stored_price = 0.00;
    if (!empty($product_data) && isset($product_data['price'])) {
        $stored_price = (float) $product_data['price'];
    }

    $stored_currency = Registry::get('currency') ?: '';

    // Upsert behavior is configurable:
// - increment: increase quantity
// - ignore: keep existing item unchanged
$existing = db_get_row("SELECT item_id, amount FROM ?:asl_list_items WHERE list_id = ?i AND extra_hash = ?s", $list_id, $extra_hash);
if ($existing) {
    if ($duplicate_mode === 'ignore') {
        return (int) $existing['item_id'];
    }
    db_query(
        "UPDATE ?:asl_list_items SET amount = ?i, note = ?s, stored_price = ?d, stored_currency = ?s, updated_timestamp = ?i WHERE item_id = ?i",
        (int) ($existing['amount'] + $amount),
        (string) $note,
        (float) $stored_price,
        (string) $stored_currency,
        time(),
        (int) $existing['item_id']
    );
    return (int) $existing['item_id'];
}

    $item_id = db_query("INSERT INTO ?:asl_list_items ?e", [
        'list_id' => $list_id,
        'product_id' => $product_id,
        'product_options' => $options_json,
        'amount' => $amount,
        'note' => (string) $note,
        'stored_price' => (float) $stored_price,
        'stored_currency' => (string) $stored_currency,
        'extra_hash' => $extra_hash,
        'timestamp' => time(),
        'updated_timestamp' => time(),
    ]);

    return (int) $item_id;
}

function fn_advanced_saved_lists_remove_item($item_id, $auth = null)
{
    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }

    $item = db_get_row("SELECT i.*, l.* FROM ?:asl_list_items i INNER JOIN ?:asl_lists l ON l.list_id = i.list_id WHERE i.item_id = ?i", (int) $item_id);
    if (!$item) {
        return false;
    }

    if (!fn_advanced_saved_lists_check_list_access($item, $auth)) {
        return false;
    }

    db_query("DELETE FROM ?:asl_list_items WHERE item_id = ?i", (int) $item_id);
    return true;
}

function fn_advanced_saved_lists_update_item_amount($item_id, $amount, $auth = null)
{
    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }
    $amount = (int) $amount;
    if ($amount <= 0) {
        $amount = 1;
    }

    $item = db_get_row("SELECT i.*, l.* FROM ?:asl_list_items i INNER JOIN ?:asl_lists l ON l.list_id = i.list_id WHERE i.item_id = ?i", (int) $item_id);
    if (!$item) {
        return false;
    }
    if (!fn_advanced_saved_lists_check_list_access($item, $auth)) {
        return false;
    }

    db_query("UPDATE ?:asl_list_items SET amount = ?i, updated_timestamp = ?i WHERE item_id = ?i", $amount, time(), (int) $item_id);
    return true;
}

function fn_advanced_saved_lists_move_item($item_id, $to_list_id, $auth = null)
{
    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }

    $item = db_get_row("SELECT * FROM ?:asl_list_items WHERE item_id = ?i", (int) $item_id);
    if (!$item) {
        return false;
    }

    [$from_list, $from_access] = fn_advanced_saved_lists_get_list((int) $item['list_id'], $auth);
    if (!$from_list || !$from_access) {
        return false;
    }

    [$to_list, $to_access] = fn_advanced_saved_lists_get_list((int) $to_list_id, $auth);
    if (!$to_list || !$to_access) {
        return false;
    }

    // Add to destination, then remove.
    $new_id = fn_advanced_saved_lists_add_item((int) $to_list_id, (int) $item['product_id'], (int) $item['amount'], fn_advanced_saved_lists_options_from_json($item['product_options']), $item['note'], true);
    db_query("DELETE FROM ?:asl_list_items WHERE item_id = ?i", (int) $item_id);

    return (int) $new_id;
}

function fn_advanced_saved_lists_get_items_enriched($list_id, $auth = null, $lang_code = CART_LANGUAGE)
{
    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }

    $items = db_get_array("SELECT * FROM ?:asl_list_items WHERE list_id = ?i ORDER BY updated_timestamp DESC, item_id DESC", (int) $list_id);
    if (!$items) {
        return [];
    }

    $enriched = [];
    foreach ($items as $item) {
        $product_id = (int) $item['product_id'];
        $product_data = fn_get_product_data($product_id, $auth, $lang_code);

        $warnings = [];
        $badge_price_changed = 'N';
        $badge_low_stock = 'N';
        $badge_unavailable = 'N';
        $available = true;

        if (empty($product_data) || (isset($product_data['status']) && $product_data['status'] !== 'A')) {
            $available = false;
            $badge_unavailable = 'Y';
            $warnings[] = __('advanced_saved_lists.product_unavailable');
        } else {
            // Price change warning
            if (isset($product_data['price'])) {
                $current_price = (float) $product_data['price'];
                $stored_price = (float) $item['stored_price'];
                if ($stored_price > 0 && abs($current_price - $stored_price) > 0.0001) {
                    $badge_price_changed = 'Y';
                    $warnings[] = __('advanced_saved_lists.price_changed');
                }
            }
// Stock warning (best-effort, but option-inventory aware when available)
if (!empty($product_data['tracking'])) {
    $tracking = (string) $product_data['tracking'];
    if ($tracking === 'O') {
        $inv_amount = fn_advanced_saved_lists_get_options_inventory_amount($product_id, $item['product_options_array']);
        if ($inv_amount !== null && $inv_amount < (int) $item['amount']) {
            $badge_low_stock = 'Y';
                        $warnings[] = __('advanced_saved_lists.low_stock');
        }
    } else {
        if (isset($product_data['amount']) && (int) $product_data['amount'] < (int) $item['amount']) {
            $badge_low_stock = 'Y';
                        $warnings[] = __('advanced_saved_lists.low_stock');
        }
    }
}
        }

        $item['product'] = $product_data;
        $item['product_options_array'] = fn_advanced_saved_lists_options_from_json($item['product_options']);
        $item['product_options_display'] = fn_advanced_saved_lists_format_options_for_display($item['product_options_array'], $lang_code);
        $item['warnings'] = $warnings;
        $item['badge_price_changed'] = $badge_price_changed;
        $item['badge_low_stock'] = $badge_low_stock;
        $item['badge_unavailable'] = $badge_unavailable;
        $item['is_available'] = $available ? 'Y' : 'N';

        $enriched[] = $item;
    }

    return $enriched;
}

function fn_advanced_saved_lists_share_list_by_email($list_id, $email, $auth = null, $lang_code = CART_LANGUAGE)
{
    if (!fn_advanced_saved_lists_allow_email_sharing()) {
        return false;
    }

    $email = trim((string) $email);
    if ($email === '') {
        return false;
    }

    if ($auth === null) {
        $auth = Tygh::$app['session']['auth'];
    }

    [$list, $access] = fn_advanced_saved_lists_get_list($list_id, $auth);
    if (!$list || !$access) {
        return false;
    }

    // Make it public for share link purposes (still uses token).
    if ($list['type'] !== 'save_for_later' && fn_advanced_saved_lists_allow_public_lists()) {
        db_query("UPDATE ?:asl_lists SET is_public = 'Y', updated_timestamp = ?i WHERE list_id = ?i", time(), (int) $list_id);
        $list['is_public'] = 'Y';
    }

    $share_url = fn_url("saved_lists.view?list_id=" . (int) $list_id . "&hash=" . urlencode($list['share_hash']), 'C', 'current');

    $items = fn_advanced_saved_lists_get_items_enriched($list_id, $auth, $lang_code);

    $from = Registry::get('settings.Company.company_users_department');
    if (empty($from)) {
        $from = Registry::get('settings.Company.site_administrator');
    }

    $tpl_data = [
        'list' => $list,
        'items' => $items,
        'share_url' => $share_url,
    ];

    // fn_send_mail expects subject/body template filenames.
    fn_send_mail(
        $email,
        $from,
        'addons/advanced_saved_lists/share_list_subj.tpl',
        'addons/advanced_saved_lists/share_list.tpl',
        [],
        $lang_code
    );

    return true;
}
