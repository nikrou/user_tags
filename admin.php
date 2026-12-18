<?php
/*
 * This file is part of user_tags package
 *
 * Copyright(c) Nicolas Roudaire  https://www.phyxo.net/
 * Licensed under the GPL version 2.0 license.
 *
 * For the full copyright and license information, please view the COPYING
 * file that was distributed with this source code.
 */

use UserTags\Admin\PendingPage;
use UserTags\Admin\PermissionsPage;

if (!defined('USER_TAGS_PATH')) {
    exit('Hacking attempt!');
}

global $template, $page;

check_status(ACCESS_ADMINISTRATOR);
include_once PHPWG_ROOT_PATH . 'admin/include/tabsheet.class.php';

$tab = in_array($_GET['tab'] ?? '', ['permissions', 'pending'], true) ? $_GET['tab'] : 'permissions';

$my_base_url = get_root_url() . 'admin.php?page=';
$page['active_menu'] = get_active_menu('tags');
$tabsheet = new tabsheet();
$tabsheet->set_id('tags');
$tabsheet->select('user_tags_' . $tab);
$tabsheet->assign();

$template->assign([
    'USER_TAGS_PATH' => USER_TAGS_PATH,
    'PWG_TOKEN' => get_pwg_token(),
]);

if ($tab === 'pending') {
    PendingPage::render();
} else {
    PermissionsPage::render();
}

$template->assign_var_from_handle('ADMIN_CONTENT', 'user_tags_content');
