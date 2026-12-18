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

require_once __DIR__ . '/../vendor/autoload.php';

// The tests use the status functions of Piwigo core, from a Piwigo checkout next to the plugin by default.
$piwigo_root = rtrim(getenv('PIWIGO_ROOT') ?: __DIR__ . '/../../Piwigo', '/') . '/';
if (!is_file($piwigo_root . 'include/functions_user.inc.php')) {
    fwrite(STDERR, "Piwigo is not found in $piwigo_root. Set PIWIGO_ROOT to the directory of a Piwigo checkout.\n");
    exit(1);
}

define('PHPWG_ROOT_PATH', $piwigo_root);
$GLOBALS['prefixeTable'] = 'piwigo_';
$GLOBALS['conf'] = ['guest_access' => true];

require_once PHPWG_ROOT_PATH . 'include/constants.php';
require_once PHPWG_ROOT_PATH . 'include/functions_plugins.inc.php';
require_once PHPWG_ROOT_PATH . 'include/functions_user.inc.php';
