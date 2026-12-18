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

use DerivativeImage;
use UserTags\PendingRepository;
use UserTags\TagEditor;

final class PendingPage
{
    public static function render(): void
    {
        global $template, $conf;

        $repository = new PendingRepository();
        $repository->deleteObsolete();
        $rows = $repository->findAll();

        $images = [];
        $users = [];
        if ($rows !== []) {
            $query = 'SELECT id, file, name, path, representative_ext, width, height, rotation FROM ' . IMAGES_TABLE;
            $query .= ' WHERE id IN (' . implode(',', array_unique(array_column($rows, 'image_id'))) . ')';
            $images = query2array($query, 'id');

            $query = 'SELECT ' . $conf['user_fields']['id'] . ' AS id, ' . $conf['user_fields']['username'] . ' AS name FROM ' . USERS_TABLE;
            $query .= ' WHERE ' . $conf['user_fields']['id'] . ' IN (' . implode(',', array_unique(array_column($rows, 'user_id'))) . ')';
            $users = query2array($query, 'id', 'name');
        }

        $proposals = [];
        foreach ($rows as $row) {
            $image = $images[$row['image_id']];
            $proposals[] = [
                'ID' => $row['id'],
                'ACTION' => $row['action']->value,
                'TAG' => TagEditor::renderTagName($row['tag_name']),
                'IS_NEW' => $row['tag_id'] === null,
                'USER' => $users[$row['user_id']] ?? '?',
                'DATE' => format_date($row['created_on'], ['day', 'month', 'year', 'time']),
                'THUMB' => DerivativeImage::thumb_url($image),
                'IMAGE_NAME' => render_element_name($image),
                'U_EDIT' => get_root_url() . 'admin.php?page=photo-' . $row['image_id'],
            ];
        }

        $template->assign([
            'USER_TAGS_PROPOSALS' => $proposals,
            'USER_TAGS_DATA' => json_encode([
                'api' => get_root_url() . 'ws.php?format=json',
                'token' => get_pwg_token(),
                'labels' => [
                    'none' => l10n('No proposal waiting for validation'),
                    'validated' => l10n('Changes validated'),
                    'rejected' => l10n('Changes rejected'),
                    'error' => l10n('An error has occured'),
                ],
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR),
        ]);
        $template->set_filename('user_tags_content', USER_TAGS_REALPATH . 'template/pending.tpl');
    }
}
