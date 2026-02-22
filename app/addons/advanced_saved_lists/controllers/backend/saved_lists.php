<?php
defined('BOOTSTRAP') or die('Access denied');

use Tygh\Registry;
use Tygh\Tygh;

if (AREA !== 'A') {
    return [CONTROLLER_STATUS_DENIED];
}

if ($mode === 'manage') {
    $params = $_REQUEST;
    $page = !empty($params['page']) ? (int) $params['page'] : 1;
    $items_per_page = !empty($params['items_per_page']) ? (int) $params['items_per_page'] : 20;

    $condition = "1=1";
    $join = " LEFT JOIN ?:users u ON u.user_id = l.user_id ";
    $fields = "l.*, u.email as user_email";
    $limit = db_paginate($page, $items_per_page);

    if (!empty($params['q'])) {
        $q = '%' . $params['q'] . '%';
        $condition .= db_quote(" AND (l.name LIKE ?l OR u.email LIKE ?l) ", $q, $q);
    }

    if (!empty($params['type'])) {
        $condition .= db_quote(" AND l.type = ?s ", $params['type']);
    }

    $lists = db_get_array("SELECT $fields FROM ?:asl_lists l $join WHERE $condition ORDER BY l.updated_timestamp DESC $limit");
    $total = db_get_field("SELECT COUNT(*) FROM ?:asl_lists l $join WHERE $condition");

    foreach ($lists as &$l) {
        $l['items_count'] = (int) db_get_field("SELECT COUNT(*) FROM ?:asl_list_items WHERE list_id = ?i", $l['list_id']);
    }
    unset($l);

    $search = [
        'page' => $page,
        'items_per_page' => $items_per_page,
        'total_items' => (int) $total,
    ];

    Tygh::$app['view']->assign('asl_admin_lists', $lists);
    Tygh::$app['view']->assign('search', $search);

    return [CONTROLLER_STATUS_OK];
}

if ($mode === 'view') {
    $list_id = (int) ($_REQUEST['list_id'] ?? 0);
    $list = db_get_row("SELECT l.*, u.email as user_email FROM ?:asl_lists l LEFT JOIN ?:users u ON u.user_id = l.user_id WHERE l.list_id = ?i", $list_id);
    if (!$list) {
        return [CONTROLLER_STATUS_DENIED];
    }
    $items = db_get_array("SELECT * FROM ?:asl_list_items WHERE list_id = ?i ORDER BY updated_timestamp DESC", $list_id);

    Tygh::$app['view']->assign('asl_admin_list', $list);
    Tygh::$app['view']->assign('asl_admin_items', $items);

    return [CONTROLLER_STATUS_OK];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($mode === 'delete') {
        $list_id = (int) ($_REQUEST['list_id'] ?? 0);
        db_query("DELETE FROM ?:asl_list_items WHERE list_id = ?i", $list_id);
        db_query("DELETE FROM ?:asl_lists WHERE list_id = ?i", $list_id);
        fn_set_notification('N', __('notice'), __('advanced_saved_lists.list_deleted'));
        return [CONTROLLER_STATUS_REDIRECT, 'saved_lists.manage'];
    }
}

return [CONTROLLER_STATUS_REDIRECT, 'saved_lists.manage'];
