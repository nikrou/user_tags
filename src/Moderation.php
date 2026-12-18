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

final readonly class Moderation
{
    public function __construct(private PendingRepository $pending = new PendingRepository())
    {
        include_once PHPWG_ROOT_PATH . 'admin/include/functions.php';
    }

    /**
     * @param list<int> $ids
     */
    public function validate(array $ids): int
    {
        $rows = $this->pending->findByIds($ids);
        foreach ($rows as $row) {
            $tag_id = $row['tag_id'] ?? (int) tag_id_from_tag_name(pwg_db_real_escape_string($row['tag_name']));

            match ($row['action']) {
                Action::Add => add_tags([$tag_id], [$row['image_id']]),
                Action::Delete => TagEditor::dissociate($row['image_id'], [$tag_id]),
            };
        }

        $this->pending->delete(array_column($rows, 'id'));
        $this->pending->deleteObsolete();

        return count($rows);
    }

    /**
     * @param list<int> $ids
     */
    public function reject(array $ids): int
    {
        $rows = $this->pending->findByIds($ids);
        $this->pending->delete(array_column($rows, 'id'));

        return count($rows);
    }
}
