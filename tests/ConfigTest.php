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

final class ConfigTest extends TestCase
{
    public function testDefaultsAllowNobodyAndNotifyAdministrators(): void
    {
        $config = Config::fromArray([]);

        $this->assertTrue($config->add->allowed->isEmpty());
        $this->assertTrue($config->delete->allowed->isEmpty());
        $this->assertFalse($config->add->moderated);
        $this->assertFalse($config->existingTagsOnly);
        $this->assertFalse($config->showPendingAdded);
        $this->assertFalse($config->showPendingDeleted);
        $this->assertTrue($config->notifyAdmins);
    }

    public function testToArrayGivesBackWhatFromArrayRead(): void
    {
        $data = [
            'add' => [
                'allowed' => ['status' => 'normal', 'groups' => [1], 'users' => []],
                'moderated' => true,
                'trusted' => ['status' => 'admin', 'groups' => [], 'users' => [4]],
            ],
            'delete' => [
                'allowed' => ['status' => 'generic', 'groups' => [], 'users' => []],
                'moderated' => false,
                'trusted' => ['status' => '', 'groups' => [], 'users' => []],
            ],
            'existing_tags_only' => true,
            'show_pending_added' => true,
            'show_pending_deleted' => false,
            'notify_admins' => false,
        ];

        $this->assertSame($data, Config::fromArray($data)->toArray());
    }

    public function testRuleReturnsTheRuleOfTheAction(): void
    {
        $config = Config::fromArray(['add' => ['moderated' => true]]);

        $this->assertTrue($config->rule(Action::Add)->moderated);
        $this->assertFalse($config->rule(Action::Delete)->moderated);
    }

    public function testFromVersion1JsonReadsThePermissionsOfVersion1(): void
    {
        $config = Config::fromVersion1Json('{"permissions":{"tags_permission_add":"normal","tags_permission_delete":"admin","tags_existing_only":true}}');

        $this->assertSame('normal', $config->add->allowed->minimumStatus);
        $this->assertSame('admin', $config->delete->allowed->minimumStatus);
        $this->assertTrue($config->existingTagsOnly);
        $this->assertFalse($config->add->moderated);
        $this->assertTrue($config->notifyAdmins);
    }

    public function testFromVersion1JsonReplacesAnInvalidStatusWithNobody(): void
    {
        $config = Config::fromVersion1Json('{"permissions":{"tags_permission_add":"hacker","tags_permission_delete":5}}');

        $this->assertSame('', $config->add->allowed->minimumStatus);
        $this->assertSame('', $config->delete->allowed->minimumStatus);
    }

    public function testFromVersion1JsonGivesTheDefaultsForInvalidJson(): void
    {
        $this->assertEquals(Config::fromArray([]), Config::fromVersion1Json('not json'));
        $this->assertEquals(Config::fromArray([]), Config::fromVersion1Json('{"permissions":"not an object"}'));
    }
}
