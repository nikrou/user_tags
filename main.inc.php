<?php
/*
Plugin Name: User Tags
Version: 2.0.1
Description: Allow visitors to add and delete tags on photos, with optional moderation
Plugin URI: https://piwigo.org/ext/extension_view.php?eid=441
Author: nikrou
Author URI: https://www.phyxo.net/
Has Settings: true
*/

/*
 * This file is part of user_tags package
 *
 * Copyright(c) Nicolas Roudaire  https://www.phyxo.net/
 * Licensed under the GPL version 2.0 license.
 *
 * For the full copyright and license information, please view the COPYING
 * file that was distributed with this source code.
 */

use UserTags\Admin;
use UserTags\Picture;
use UserTags\Ws;

if (!defined('PHPWG_ROOT_PATH')) {
    exit('Hacking attempt!');
}

global $prefixeTable;
require_once __DIR__ . '/vendor/autoload.php';

define('USER_TAGS_ID', basename(__DIR__));
define('USER_TAGS_PATH', PHPWG_PLUGINS_PATH . USER_TAGS_ID . '/');
define('USER_TAGS_REALPATH', __DIR__ . '/');
define('USER_TAGS_ADMIN', get_root_url() . 'admin.php?page=plugin-' . USER_TAGS_ID);
define('USER_TAGS_PENDING_TABLE', $prefixeTable . 'user_tags_pending');

add_event_handler('init', static fn () => load_language('plugin.lang', USER_TAGS_REALPATH));
add_event_handler('ws_add_methods', Ws::register(...));

if (defined('IN_ADMIN')) {
    add_event_handler('get_admin_plugin_menu_links', Admin::menuLinks(...));
    add_event_handler('tabsheet_before_select', Admin::tagsTabsheet(...), EVENT_HANDLER_PRIORITY_NEUTRAL);
    add_event_handler('loc_begin_admin_page', Admin::pendingNotice(...));
    add_event_handler('get_popup_help_content', Admin::help(...), EVENT_HANDLER_PRIORITY_NEUTRAL);
} else {
    add_event_handler('loc_end_picture', Picture::render(...));
}
