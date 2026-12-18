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

/**
 * @phpstan-import-type PendingRow from PendingRepository
 *
 * @phpstan-type TagItem array{key: string, name: string, url: ?string, state: 'validated'|'pending-add'|'pending-delete', removable: bool}
 * @phpstan-type UpdateResult array{tags: list<TagItem>, infos: list<string>, errors: list<string>}
 */
final readonly class TagEditor
{
    private const string NEW_TAG_KEY_PREFIX = 'p';

    public function __construct(
        private Config $config,
        private Permissions $permissions,
        private PendingRepository $pending = new PendingRepository(),
    ) {
        include_once PHPWG_ROOT_PATH . 'admin/include/functions.php';
    }

    /**
     * @return list<TagItem>
     */
    public function editorTags(int $image_id): array
    {
        $pending_deletes = [];
        $pending_adds = [];
        foreach ($this->pending->findByImage($image_id) as $row) {
            if ($row['user_id'] !== $this->permissions->userId) {
                continue;
            }
            if ($row['action'] === Action::Delete) {
                $pending_deletes[$row['tag_id']] = true;
            } else {
                $pending_adds[] = $row;
            }
        }

        $items = [];
        foreach ($this->validatedTags($image_id) as $tag) {
            $pending_delete = isset($pending_deletes[(int) $tag['id']]);
            $items[] = [
                'key' => (string) $tag['id'],
                'name' => self::renderTagName($tag['name'], $tag),
                'url' => make_index_url(['tags' => [$tag]]),
                'state' => $pending_delete ? 'pending-delete' : 'validated',
                'removable' => !$pending_delete && $this->permissions->can(Action::Delete),
            ];
        }

        foreach ($pending_adds as $row) {
            $items[] = [
                'key' => $row['tag_id'] === null ? self::NEW_TAG_KEY_PREFIX . $row['id'] : (string) $row['tag_id'],
                'name' => self::renderTagName($row['tag_name']),
                'url' => null,
                'state' => 'pending-add',
                'removable' => true,
            ];
        }

        return $items;
    }

    public function canSee(int $image_id): bool
    {
        $query = 'SELECT 1 FROM ' . IMAGE_CATEGORY_TABLE . ' WHERE image_id = ' . $image_id
            . get_sql_condition_FandF([
                'forbidden_categories' => 'category_id',
                'visible_categories' => 'category_id',
                'visible_images' => 'image_id',
            ], ' AND ') . ' LIMIT 1';

        return pwg_db_num_rows(pwg_query($query)) > 0;
    }

    /**
     * @param list<int>    $added_tag_ids
     * @param list<string> $names_to_create
     * @param list<string> $removed_keys
     *
     * @return UpdateResult
     */
    public function update(int $image_id, array $added_tag_ids, array $names_to_create, array $removed_keys): array
    {
        $errors = [];
        $applied = false;
        $proposals = [];

        $this->pending->deleteObsolete();
        $validated = [];
        foreach ($this->validatedTags($image_id) as $tag) {
            $validated[(int) $tag['id']] = $tag['name'];
        }
        $pending = $this->pending->findByImage($image_id);

        $tag_ids = array_merge($added_tag_ids, $this->findOrCreateTags($names_to_create, $pending, $image_id, $errors, $applied, $proposals));

        if ($tag_ids !== [] && !$this->permissions->can(Action::Add)) {
            $errors[] = l10n('You are not allowed to add tags');
            $tag_ids = [];
        }

        $names = [];
        if ($tag_ids !== []) {
            foreach (query2array('SELECT id, name FROM ' . TAGS_TABLE . ' WHERE id IN (' . implode(',', array_unique($tag_ids)) . ')') as $tag) {
                $names[(int) $tag['id']] = $tag['name'];
            }
        }

        $to_add = [];
        foreach ($names as $tag_id => $name) {
            if ($cancelled = $this->findPending($pending, Action::Delete, $tag_id)) {
                $this->pending->delete(array_column($cancelled, 'id'));
                $applied = true;
            } elseif (!isset($validated[$tag_id]) && !$this->findPending($pending, Action::Add, $tag_id)) {
                if ($this->permissions->isModerated(Action::Add)) {
                    $this->pending->add($image_id, $tag_id, $name, Action::Add, $this->permissions->userId);
                    $proposals[] = '+ ' . $name;
                } else {
                    $to_add[] = $tag_id;
                }
            }
        }
        if ($to_add !== []) {
            add_tags($to_add, [$image_id]);
            $applied = true;
        }

        $to_remove = [];
        foreach (array_unique($removed_keys) as $key) {
            if ($withdrawn = $this->findPendingAdd($pending, $key)) {
                if ($withdrawn['user_id'] !== $this->permissions->userId && !$this->permissions->can(Action::Delete)) {
                    $errors[] = l10n('You are not allowed to delete tags');
                    continue;
                }
                $this->pending->delete([$withdrawn['id']]);
                $applied = true;
            } elseif (ctype_digit($key) && isset($validated[(int) $key])) {
                $tag_id = (int) $key;
                if (!$this->permissions->can(Action::Delete)) {
                    $errors[] = l10n('You are not allowed to delete tags');
                } elseif (!$this->findPending($pending, Action::Delete, $tag_id)) {
                    if ($this->permissions->isModerated(Action::Delete)) {
                        $this->pending->add($image_id, $tag_id, $validated[$tag_id], Action::Delete, $this->permissions->userId);
                        $proposals[] = '- ' . $validated[$tag_id];
                    } else {
                        $to_remove[] = $tag_id;
                    }
                }
            }
        }
        if ($to_remove !== []) {
            self::dissociate($image_id, $to_remove);
            $applied = true;
        }

        if ($proposals !== [] && $this->config->notifyAdmins) {
            $this->notifyAdmins($image_id, $proposals);
        }

        $infos = [];
        if ($applied) {
            $infos[] = l10n('Tags updated');
        }
        if ($proposals !== []) {
            $infos[] = l10n('Your changes will be published after validation by an administrator');
        }

        return [
            'tags' => $this->editorTags($image_id),
            'infos' => $infos,
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * @param array<string, mixed> $tag
     */
    public static function renderTagName(string $name, array $tag = []): string
    {
        $rendered = trigger_change('render_tag_name', $name, $tag);

        return is_string($rendered) ? $rendered : $name;
    }

    /**
     * @param list<int> $tag_ids
     */
    public static function dissociate(int $image_id, array $tag_ids): void
    {
        include_once PHPWG_ROOT_PATH . 'admin/include/functions.php';

        pwg_query('DELETE FROM ' . IMAGE_TAG_TABLE . ' WHERE image_id = ' . $image_id . ' AND tag_id IN (' . implode(',', $tag_ids) . ')');
        update_images_lastmodified([$image_id]);
        invalidate_user_cache_nb_tags();
    }

    /**
     * @param list<string>     $names
     * @param list<PendingRow> $pending
     * @param list<string>     $errors
     * @param list<string>     $proposals
     *
     * @return list<int>
     */
    private function findOrCreateTags(array $names, array $pending, int $image_id, array &$errors, bool &$applied, array &$proposals): array
    {
        $tag_ids = [];
        foreach ($names as $name) {
            $name = trim(strip_tags($name));
            if ($name === '') {
                continue;
            }

            $existing = query2array('SELECT id FROM ' . TAGS_TABLE . ' WHERE name = \'' . pwg_db_real_escape_string($name) . '\'', null, 'id');
            if ($existing !== []) {
                $tag_ids[] = (int) $existing[0];
            } elseif (!$this->permissions->can(Action::Add)) {
                $errors[] = l10n('You are not allowed to add tags');
            } elseif (!$this->permissions->canCreateTags()) {
                $errors[] = l10n('You can only add existing tags');
            } elseif (array_filter($pending, static fn (array $row) => $row['action'] === Action::Add && $row['tag_id'] === null && $row['tag_name'] === $name) !== []) {
                continue;
            } elseif ($this->permissions->isModerated(Action::Add)) {
                $this->pending->add($image_id, null, $name, Action::Add, $this->permissions->userId);
                $proposals[] = '+ ' . $name;
            } else {
                add_tags([tag_id_from_tag_name(pwg_db_real_escape_string($name))], [$image_id]);
                $applied = true;
            }
        }

        return $tag_ids;
    }

    /**
     * @param list<PendingRow> $pending
     *
     * @return list<PendingRow>
     */
    private function findPending(array $pending, Action $action, int $tag_id): array
    {
        return array_values(array_filter($pending, static fn (array $row) => $row['action'] === $action && $row['tag_id'] === $tag_id));
    }

    /**
     * @param list<PendingRow> $pending
     *
     * @return ?PendingRow
     */
    private function findPendingAdd(array $pending, string $key): ?array
    {
        foreach ($pending as $row) {
            if ($row['action'] !== Action::Add) {
                continue;
            }
            if ($key === self::NEW_TAG_KEY_PREFIX . $row['id'] || ($row['tag_id'] !== null && $key === (string) $row['tag_id'])) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return list<array{id: string, name: string, url_name: string}>
     */
    private function validatedTags(int $image_id): array
    {
        $query = 'SELECT t.id, t.name, t.url_name FROM ' . IMAGE_TAG_TABLE . ' AS it';
        $query .= ' JOIN ' . TAGS_TABLE . ' AS t ON t.id = it.tag_id';
        $query .= ' WHERE it.image_id = ' . $image_id;
        $query .= ' ORDER BY t.name';

        return array_values(query2array($query));
    }

    /**
     * @param list<string> $proposals
     */
    private function notifyAdmins(int $image_id, array $proposals): void
    {
        global $user;

        include_once PHPWG_ROOT_PATH . 'include/functions_mail.inc.php';

        pwg_mail_notification_admins(
            get_l10n_args('Tags proposed for photo #%d', $image_id),
            [
                get_l10n_args('%s proposed these changes:', stripslashes((string) $user['username'])),
                get_l10n_args('%s', implode("\n", $proposals)),
                get_l10n_args('Validate or reject them: %s', get_absolute_root_url() . 'admin.php?page=plugin-' . USER_TAGS_ID . '-pending'),
            ],
        );
    }
}
