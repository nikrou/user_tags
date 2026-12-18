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

namespace UserTags\Admin;

use UserTags\Admin;
use UserTags\Audience;
use UserTags\Config;

final class PermissionsPage
{
    public static function render(): void
    {
        global $template, $conf;

        $config = Config::load()->toArray();

        $user_ids = [];
        foreach (['add', 'delete'] as $action) {
            foreach (['allowed', 'trusted'] as $audience) {
                $user_ids = array_merge($user_ids, $config[$action][$audience]['users']);
            }
        }

        $users = [];
        if ($user_ids !== []) {
            $query = 'SELECT ' . $conf['user_fields']['id'] . ' AS id, ' . $conf['user_fields']['username'] . ' AS name';
            $query .= ' FROM ' . USERS_TABLE;
            $query .= ' WHERE ' . $conf['user_fields']['id'] . ' IN (' . implode(',', array_unique($user_ids)) . ')';
            $users = query2array($query, 'id', 'name');
        }

        $statuses = [];
        foreach (Audience::statuses() as $status) {
            $statuses[$status] = l10n('user_status_' . $status);
        }

        $data = [
            'api' => get_root_url() . 'ws.php?format=json',
            'token' => get_pwg_token(),
            'config' => $config,
            'groupNames' => array_map(strval(...), query2array('SELECT id, name FROM ' . GROUPS_TABLE . ' ORDER BY name', 'id', 'name')),
            'userNames' => array_map(strval(...), $users),
            'labels' => [
                'groups' => l10n('Groups'),
                'users' => l10n('Users'),
                'searchGroup' => l10n('Type to search a group'),
                'searchUser' => l10n('Type to search a user'),
                'noResults' => l10n('No results'),
                'remove' => l10n('Remove "%s"'),
                'error' => l10n('An error has occured'),
            ],
        ];

        $template->assign([
            'USER_TAGS_CONFIG' => $config,
            'USER_TAGS_STATUSES' => $statuses,
            'USER_TAGS_DATA' => json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR),
            'U_HELP' => get_root_url() . 'admin/popuphelp.php?page=' . Admin::HELP_PAGE,
            'isWebmaster' => is_webmaster(),
        ]);
        $template->set_filename('user_tags_content', USER_TAGS_REALPATH . 'template/permissions.tpl');
    }
}
