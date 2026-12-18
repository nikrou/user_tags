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
 * @phpstan-import-type AudienceArray from Audience
 *
 * @phpstan-type RuleArray array{allowed: AudienceArray, moderated: bool, trusted: AudienceArray}
 */
final readonly class Rule
{
    public function __construct(
        public Audience $allowed = new Audience(),
        public bool $moderated = false,
        public Audience $trusted = new Audience(),
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            Audience::fromArray((array) ($data['allowed'] ?? [])),
            (bool) ($data['moderated'] ?? false),
            Audience::fromArray((array) ($data['trusted'] ?? [])),
        );
    }

    /**
     * @return RuleArray
     */
    public function toArray(): array
    {
        return [
            'allowed' => $this->allowed->toArray(),
            'moderated' => $this->moderated,
            'trusted' => $this->trusted->toArray(),
        ];
    }
}
