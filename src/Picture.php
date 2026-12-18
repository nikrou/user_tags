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

namespace UserTags;

use Template;

final class Picture
{
    public static function render(): void
    {
        /** @var Template $template */
        global $template, $picture;

        $config = Config::load();
        $permissions = Permissions::forCurrentUser($config);
        $editor = new TagEditor($config, $permissions);
        $image_id = (int) $picture['current']['id'];

        $tags = $editor->editorTags($image_id);
        $has_pending = array_filter($tags, static fn (array $tag) => $tag['state'] !== 'validated') !== [];
        if (!$permissions->canEdit() && !$has_pending) {
            return;
        }

        if ($template->get_template_vars('related_tags') === null) {
            $template->assign('related_tags', []);
        }

        $data = [
            'api' => get_root_url() . 'ws.php?format=json',
            'token' => get_pwg_token(),
            'imageId' => $image_id,
            'canAdd' => $permissions->can(Action::Add),
            'canDelete' => $permissions->can(Action::Delete),
            'canCreate' => $permissions->canCreateTags(),
            'showPendingAdded' => $config->showPendingAdded,
            'showPendingDeleted' => $config->showPendingDeleted,
            'tags' => $tags,
            'labels' => [
                'edit' => l10n('Edit tags'),
                'save' => l10n('Save'),
                'cancel' => l10n('Cancel'),
                'placeholder' => l10n('Type to search or create a tag'),
                'placeholderExisting' => l10n('Type to search a tag'),
                'noResults' => l10n('No results'),
                'create' => l10n('Create tag "%s"'),
                'remove' => l10n('Remove tag "%s"'),
                'restore' => l10n('Keep tag "%s"'),
                'pendingAdd' => l10n('Waiting for validation'),
                'pendingDelete' => l10n('Deletion waiting for validation'),
                'error' => l10n('An error has occured'),
            ],
        ];

        $template->set_filename('user_tags_picture', USER_TAGS_REALPATH . 'template/picture.tpl');
        $template->assign([
            'USER_TAGS_PATH' => USER_TAGS_PATH,
            'USER_TAGS_DATA' => json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR),
        ]);
        $template->concat('PLUGIN_PICTURE_AFTER', $template->parse('user_tags_picture', true));
    }
}
