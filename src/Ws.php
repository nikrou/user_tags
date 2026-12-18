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

use PwgError;
use PwgServer;

/**
 * @phpstan-import-type TagItem from TagEditor
 * @phpstan-import-type UpdateResult from TagEditor
 */
final class Ws
{
    private const int SEARCH_LIMIT = 20;

    /**
     * @param array{0: PwgServer} $arr
     */
    public static function register(array $arr): void
    {
        $service = $arr[0];

        $service->addMethod(
            'user_tags.tags.search',
            self::search(...),
            ['q' => ['default' => '']],
            'Returns the tags whose name contains q, among the tags the user can see.',
        );

        $service->addMethod(
            'user_tags.tags.update',
            self::update(...),
            [
                'pwg_token' => [],
                'image_id' => ['type' => WS_TYPE_ID],
                'tag_ids' => ['flags' => WS_PARAM_FORCE_ARRAY | WS_PARAM_OPTIONAL, 'type' => WS_TYPE_ID],
                'new_tags' => ['flags' => WS_PARAM_FORCE_ARRAY | WS_PARAM_OPTIONAL],
                'removed' => ['flags' => WS_PARAM_FORCE_ARRAY | WS_PARAM_OPTIONAL],
            ],
            'Adds tags to a photo and removes tags from it. Moderated changes wait for an administrator.',
            null,
            ['post_only' => true],
        );

        $service->addMethod(
            'user_tags.config.save',
            self::saveConfig(...),
            ['pwg_token' => [], 'config' => []],
            'Saves the plugin configuration, given as JSON.',
            null,
            ['post_only' => true, 'admin_only' => true],
        );

        $service->addMethod(
            'user_tags.pending.validate',
            self::validate(...),
            ['pwg_token' => [], 'ids' => ['flags' => WS_PARAM_FORCE_ARRAY, 'type' => WS_TYPE_ID]],
            'Applies proposed tag changes.',
            null,
            ['post_only' => true, 'admin_only' => true],
        );

        $service->addMethod(
            'user_tags.pending.reject',
            self::reject(...),
            ['pwg_token' => [], 'ids' => ['flags' => WS_PARAM_FORCE_ARRAY, 'type' => WS_TYPE_ID]],
            'Discards proposed tag changes.',
            null,
            ['post_only' => true, 'admin_only' => true],
        );
    }

    /**
     * @param array{q: string} $params
     *
     * @return list<array{key: string, name: string}>
     */
    public static function search(array $params, PwgServer $service): array
    {
        $q = trim(stripslashes($params['q']));

        $tags = [];
        foreach (get_available_tags() as $tag) {
            $name = TagEditor::renderTagName($tag['name'], $tag);
            if ($q === '' || mb_stripos(strip_tags($name), $q) !== false) {
                $tags[] = ['key' => (string) $tag['id'], 'name' => $name];
            }
        }
        usort($tags, static fn (array $a, array $b) => strnatcasecmp($a['name'], $b['name']));

        return array_slice($tags, 0, self::SEARCH_LIMIT);
    }

    /**
     * @param array{pwg_token: string, image_id: int, tag_ids?: list<int>, new_tags?: list<string>, removed?: list<string>} $params
     *
     * @return PwgError|UpdateResult
     */
    public static function update(array $params, PwgServer $service): PwgError|array
    {
        if ($params['pwg_token'] !== get_pwg_token()) {
            return new PwgError(403, 'Invalid security token');
        }

        $config = Config::load();
        $permissions = Permissions::forCurrentUser($config);
        if (!$permissions->canEdit()) {
            return new PwgError(403, l10n('You are not allowed to add nor delete tags'));
        }

        $editor = new TagEditor($config, $permissions);
        if (!$editor->canSee($params['image_id'])) {
            return new PwgError(404, 'Invalid image_id');
        }

        return $editor->update(
            $params['image_id'],
            array_map(intval(...), $params['tag_ids'] ?? []),
            array_map(stripslashes(...), $params['new_tags'] ?? []),
            array_map(strval(...), $params['removed'] ?? []),
        );
    }

    /**
     * @param array{pwg_token: string, config: string} $params
     */
    public static function saveConfig(array $params, PwgServer $service): PwgError|string
    {
        if ($params['pwg_token'] !== get_pwg_token()) {
            return new PwgError(403, 'Invalid security token');
        }

        if (!is_webmaster()) {
            return new PwgError(403, 'Only webmasters can change the configuration');
        }

        $data = json_decode(stripslashes($params['config']), true);
        if (!is_array($data)) {
            return new PwgError(WS_ERR_INVALID_PARAM, 'Invalid config');
        }

        Config::fromArray($data)->save();

        return l10n('Your configuration settings are saved');
    }

    /**
     * @param array{pwg_token: string, ids: list<int>} $params
     *
     * @return PwgError|array{count: int}
     */
    public static function validate(array $params, PwgServer $service): PwgError|array
    {
        if ($params['pwg_token'] !== get_pwg_token()) {
            return new PwgError(403, 'Invalid security token');
        }

        return ['count' => (new Moderation())->validate(array_map(intval(...), $params['ids']))];
    }

    /**
     * @param array{pwg_token: string, ids: list<int>} $params
     *
     * @return PwgError|array{count: int}
     */
    public static function reject(array $params, PwgServer $service): PwgError|array
    {
        if ($params['pwg_token'] !== get_pwg_token()) {
            return new PwgError(403, 'Invalid security token');
        }

        return ['count' => (new Moderation())->reject(array_map(intval(...), $params['ids']))];
    }
}
