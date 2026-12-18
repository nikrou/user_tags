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
 * tag_id is null when the proposal adds a tag that doesn't exist yet: the
 * tag is created only when an administrator validates the proposal.
 *
 * @phpstan-type PendingRow array{id: int, image_id: int, tag_id: ?int, tag_name: string, action: Action, user_id: int, created_on: string}
 */
final class PendingRepository
{
    public function add(int $image_id, ?int $tag_id, string $tag_name, Action $action, int $user_id): void
    {
        single_insert(USER_TAGS_PENDING_TABLE, [
            'image_id' => $image_id,
            'tag_id' => $tag_id,
            'tag_name' => pwg_db_real_escape_string($tag_name),
            'action' => $action->value,
            'user_id' => $user_id,
            'created_on' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return list<PendingRow>
     */
    public function findByImage(int $image_id): array
    {
        return $this->select('WHERE image_id = ' . $image_id);
    }

    /**
     * @param list<int> $ids
     *
     * @return list<PendingRow>
     */
    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->select('WHERE id IN (' . implode(',', $ids) . ')');
    }

    /**
     * @return list<PendingRow>
     */
    public function findAll(): array
    {
        return $this->select('ORDER BY created_on DESC, id DESC');
    }

    /**
     * @param list<int> $ids
     */
    public function delete(array $ids): void
    {
        if ($ids !== []) {
            pwg_query('DELETE FROM ' . USER_TAGS_PENDING_TABLE . ' WHERE id IN (' . implode(',', $ids) . ')');
        }
    }

    public function deleteObsolete(): void
    {
        $query = 'DELETE p FROM ' . USER_TAGS_PENDING_TABLE . ' AS p';
        $query .= ' LEFT JOIN ' . IMAGES_TABLE . ' AS i ON i.id = p.image_id';
        $query .= ' LEFT JOIN ' . TAGS_TABLE . ' AS t ON t.id = p.tag_id';
        $query .= ' LEFT JOIN ' . IMAGE_TAG_TABLE . ' AS it ON it.image_id = p.image_id AND it.tag_id = p.tag_id';
        $query .= ' WHERE i.id IS NULL';
        $query .= ' OR (p.tag_id IS NOT NULL AND t.id IS NULL)';
        $query .= ' OR (p.action = \'' . Action::Add->value . '\' AND it.tag_id IS NOT NULL)';
        $query .= ' OR (p.action = \'' . Action::Delete->value . '\' AND it.tag_id IS NULL)';
        pwg_query($query);
    }

    public function count(): int
    {
        [$count] = pwg_db_fetch_row(pwg_query('SELECT COUNT(*) FROM ' . USER_TAGS_PENDING_TABLE));

        return (int) $count;
    }

    /**
     * @return list<PendingRow>
     */
    private function select(string $clause): array
    {
        $rows = query2array('SELECT id, image_id, tag_id, tag_name, action, user_id, created_on FROM ' . USER_TAGS_PENDING_TABLE . ' ' . $clause);

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'image_id' => (int) $row['image_id'],
            'tag_id' => $row['tag_id'] === null ? null : (int) $row['tag_id'],
            'tag_name' => $row['tag_name'],
            'action' => Action::from($row['action']),
            'user_id' => (int) $row['user_id'],
            'created_on' => $row['created_on'],
        ], array_values($rows));
    }
}
