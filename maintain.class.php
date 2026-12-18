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

if (!defined('PHPWG_ROOT_PATH')) {
    exit('Hacking attempt!');
}

require_once __DIR__ . '/vendor/autoload.php';

use UserTags\Config;

class user_tags_maintain extends PluginMaintain
{
    private readonly string $table;

    public function __construct($id)
    {
        global $prefixeTable;

        parent::__construct($id);
        $this->table = $prefixeTable . 'user_tags_pending';
    }

    /**
     * @param list<string> $errors
     */
    #[Override]
    public function install($plugin_version, &$errors = []): void
    {
        global $conf;

        $query = 'CREATE TABLE IF NOT EXISTS `' . $this->table . '` (';
        $query .= ' `id` int unsigned NOT NULL AUTO_INCREMENT,';
        $query .= ' `image_id` mediumint unsigned NOT NULL,';
        $query .= ' `tag_id` smallint unsigned DEFAULT NULL,';
        $query .= ' `tag_name` varchar(255) NOT NULL,';
        $query .= ' `action` enum(\'add\',\'delete\') NOT NULL,';
        $query .= ' `user_id` mediumint unsigned NOT NULL,';
        $query .= ' `created_on` datetime NOT NULL,';
        $query .= ' PRIMARY KEY (`id`),';
        $query .= ' KEY `image_id` (`image_id`)';
        $query .= ') ENGINE=MyISAM DEFAULT CHARSET=utf8';
        pwg_query($query);

        if (!isset($conf[Config::KEY])) {
            (new Config())->save();
        } elseif (str_starts_with((string) $conf[Config::KEY], '{')) {
            Config::fromVersion1Json($conf[Config::KEY])->save();
        }
    }

    /**
     * @param list<string> $errors
     */
    #[Override]
    public function update($old_version, $new_version, &$errors = []): void
    {
        $this->install($new_version, $errors);
    }

    #[Override]
    public function uninstall(): void
    {
        conf_delete_param(Config::KEY);
        pwg_query('DROP TABLE IF EXISTS `' . $this->table . '`');
    }
}
