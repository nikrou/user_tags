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
 * @phpstan-import-type RuleArray from Rule
 *
 * @phpstan-type ConfigArray array{add: RuleArray, delete: RuleArray, existing_tags_only: bool, show_pending_added: bool, show_pending_deleted: bool, notify_admins: bool}
 */
final readonly class Config
{
    public const string KEY = 'user_tags';

    public function __construct(
        public Rule $add = new Rule(),
        public Rule $delete = new Rule(),
        public bool $existingTagsOnly = false,
        public bool $showPendingAdded = false,
        public bool $showPendingDeleted = false,
        public bool $notifyAdmins = true,
    ) {
    }

    public function rule(Action $action): Rule
    {
        return match ($action) {
            Action::Add => $this->add,
            Action::Delete => $this->delete,
        };
    }

    public static function load(): self
    {
        global $conf;

        $value = $conf[self::KEY] ?? [];
        if (is_string($value)) {
            $value = unserialize($value, ['allowed_classes' => false]);
        }

        return self::fromArray(is_array($value) ? $value : []);
    }

    public function save(): void
    {
        conf_update_param(self::KEY, $this->toArray(), true);
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            Rule::fromArray((array) ($data['add'] ?? [])),
            Rule::fromArray((array) ($data['delete'] ?? [])),
            (bool) ($data['existing_tags_only'] ?? false),
            (bool) ($data['show_pending_added'] ?? false),
            (bool) ($data['show_pending_deleted'] ?? false),
            (bool) ($data['notify_admins'] ?? true),
        );
    }

    public static function fromVersion1Json(string $json): self
    {
        $settings = json_decode($json, true);
        $permissions = is_array($settings) && is_array($settings['permissions'] ?? null) ? $settings['permissions'] : [];

        return new self(
            new Rule(Audience::fromArray(['status' => $permissions['tags_permission_add'] ?? ''])),
            new Rule(Audience::fromArray(['status' => $permissions['tags_permission_delete'] ?? ''])),
            (bool) ($permissions['tags_existing_only'] ?? false),
        );
    }

    /**
     * @return ConfigArray
     */
    public function toArray(): array
    {
        return [
            'add' => $this->add->toArray(),
            'delete' => $this->delete->toArray(),
            'existing_tags_only' => $this->existingTagsOnly,
            'show_pending_added' => $this->showPendingAdded,
            'show_pending_deleted' => $this->showPendingDeleted,
            'notify_admins' => $this->notifyAdmins,
        ];
    }
}
