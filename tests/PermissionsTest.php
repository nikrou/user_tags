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

namespace UserTags\Tests;

use PHPUnit\Framework\TestCase;
use UserTags\Action;
use UserTags\Config;
use UserTags\Permissions;

final class PermissionsTest extends TestCase
{
    private const int USER_ID = 42;
    private const int GROUP_ID = 7;

    public function testAUserCanDoAnActionWhenTheRuleAllowsThem(): void
    {
        $config = Config::fromArray([
            'add' => ['allowed' => ['status' => 'normal']],
            'delete' => ['allowed' => ['groups' => [self::GROUP_ID]]],
        ]);

        $permissions = $this->normalUser($config, [self::GROUP_ID]);
        $this->assertTrue($permissions->can(Action::Add));
        $this->assertTrue($permissions->can(Action::Delete));

        $permissions = $this->normalUser($config, []);
        $this->assertTrue($permissions->can(Action::Add));
        $this->assertFalse($permissions->can(Action::Delete));
    }

    public function testCanEditWhenTheUserCanAddOrDelete(): void
    {
        $this->assertFalse($this->normalUser(Config::fromArray([]))->canEdit());
        $this->assertTrue($this->normalUser(Config::fromArray(['delete' => ['allowed' => ['users' => [self::USER_ID]]]]))->canEdit());
    }

    public function testAdministratorsCanAlwaysAddAndDelete(): void
    {
        $permissions = $this->administrator(Config::fromArray([]));

        $this->assertTrue($permissions->can(Action::Add));
        $this->assertTrue($permissions->can(Action::Delete));
    }

    public function testAnActionIsModeratedWhenTheRuleSaysSo(): void
    {
        $config = Config::fromArray(['add' => ['allowed' => ['status' => 'normal'], 'moderated' => true]]);

        $this->assertTrue($this->normalUser($config)->isModerated(Action::Add));
        $this->assertFalse($this->normalUser($config)->isModerated(Action::Delete));
    }

    public function testTrustedUsersAreNotModerated(): void
    {
        $config = Config::fromArray([
            'add' => ['allowed' => ['status' => 'normal'], 'moderated' => true, 'trusted' => ['users' => [self::USER_ID]]],
        ]);

        $this->assertFalse($this->normalUser($config)->isModerated(Action::Add));
    }

    public function testAdministratorsAreNeverModerated(): void
    {
        $config = Config::fromArray(['add' => ['moderated' => true], 'delete' => ['moderated' => true]]);

        $this->assertFalse($this->administrator($config)->isModerated(Action::Add));
        $this->assertFalse($this->administrator($config)->isModerated(Action::Delete));
    }

    public function testExistingTagsOnlyPreventsUsersButNotAdministratorsFromCreatingTags(): void
    {
        $config = Config::fromArray(['existing_tags_only' => true]);

        $this->assertFalse($this->normalUser($config)->canCreateTags());
        $this->assertTrue($this->administrator($config)->canCreateTags());
        $this->assertTrue($this->normalUser(Config::fromArray([]))->canCreateTags());
    }

    /**
     * @param list<int> $groups
     */
    private function normalUser(Config $config, array $groups = []): Permissions
    {
        return new Permissions($config, self::USER_ID, 'normal', $groups, false);
    }

    private function administrator(Config $config): Permissions
    {
        return new Permissions($config, 1, 'admin', [], true);
    }
}
