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
 * @phpstan-type AudienceArray array{status: string, groups: list<int>, users: list<int>}
 */
final readonly class Audience
{
    /**
     * @param list<int> $groups
     * @param list<int> $users
     */
    public function __construct(
        public string $minimumStatus = '',
        public array $groups = [],
        public array $users = [],
    ) {
    }

    /**
     * @param list<int> $user_groups
     */
    public function contains(int $user_id, string $user_status, array $user_groups): bool
    {
        if ($this->minimumStatus !== '' && is_autorize_status(get_access_type_status($this->minimumStatus), $user_status)) {
            return true;
        }

        return in_array($user_id, $this->users, true) || array_intersect($this->groups, $user_groups) !== [];
    }

    public function isEmpty(): bool
    {
        return $this->minimumStatus === '' && $this->groups === [] && $this->users === [];
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $status = $data['status'] ?? '';

        return new self(
            is_string($status) && in_array($status, self::statuses(), true) ? $status : '',
            self::ids($data['groups'] ?? []),
            self::ids($data['users'] ?? []),
        );
    }

    /**
     * @return AudienceArray
     */
    public function toArray(): array
    {
        return ['status' => $this->minimumStatus, 'groups' => $this->groups, 'users' => $this->users];
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return ['guest', 'generic', 'normal', 'admin', 'webmaster'];
    }

    /**
     * @return list<int>
     */
    private static function ids(mixed $ids): array
    {
        if (!is_array($ids)) {
            return [];
        }

        $positive_ids = array_map(static fn (mixed $id) => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), $ids);

        return array_values(array_unique(array_filter($positive_ids, is_int(...))));
    }
}
