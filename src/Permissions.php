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

final readonly class Permissions
{
    /**
     * @param list<int> $groups
     */
    public function __construct(
        private Config $config,
        public int $userId,
        private string $status,
        private array $groups,
        private bool $isAdmin,
    ) {
    }

    public static function forCurrentUser(Config $config): self
    {
        global $user;

        $groups = query2array('SELECT group_id FROM ' . USER_GROUP_TABLE . ' WHERE user_id = ' . (int) $user['id'], null, 'group_id');

        return new self($config, (int) $user['id'], $user['status'], array_values(array_map(intval(...), $groups)), is_admin());
    }

    public function can(Action $action): bool
    {
        return $this->isAdmin || $this->config->rule($action)->allowed->contains($this->userId, $this->status, $this->groups);
    }

    public function canEdit(): bool
    {
        return $this->can(Action::Add) || $this->can(Action::Delete);
    }

    public function isModerated(Action $action): bool
    {
        $rule = $this->config->rule($action);

        return !$this->isAdmin && $rule->moderated && !$rule->trusted->contains($this->userId, $this->status, $this->groups);
    }

    public function canCreateTags(): bool
    {
        return $this->isAdmin || !$this->config->existingTagsOnly;
    }
}
