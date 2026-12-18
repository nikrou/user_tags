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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UserTags\Audience;

final class AudienceTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function statusProvider(): iterable
    {
        yield 'same status' => ['normal', 'normal', true];
        yield 'higher status' => ['normal', 'admin', true];
        yield 'lower status' => ['normal', 'generic', false];
        yield 'guest allows everybody' => ['guest', 'guest', true];
        yield 'webmaster only' => ['webmaster', 'admin', false];
        yield 'empty status allows nobody' => ['', 'webmaster', false];
    }

    #[DataProvider('statusProvider')]
    public function testContainsUsersWithTheMinimumStatusOrAbove(string $minimum_status, string $user_status, bool $expected): void
    {
        $audience = new Audience($minimum_status);

        $this->assertSame($expected, $audience->contains(42, $user_status, []));
    }

    public function testContainsMembersOfAGroup(): void
    {
        $audience = new Audience('', [3, 7]);

        $this->assertTrue($audience->contains(42, 'generic', [1, 7]));
        $this->assertFalse($audience->contains(42, 'generic', [1, 2]));
    }

    public function testContainsListedUsers(): void
    {
        $audience = new Audience('', [], [42]);

        $this->assertTrue($audience->contains(42, 'guest', []));
        $this->assertFalse($audience->contains(43, 'guest', []));
    }

    public function testIsEmptyWithoutStatusGroupsOrUsers(): void
    {
        $this->assertTrue((new Audience())->isEmpty());
        $this->assertFalse((new Audience('', [], [1]))->isEmpty());
    }

    public function testFromArrayKeepsAKnownStatus(): void
    {
        $this->assertSame('admin', Audience::fromArray(['status' => 'admin'])->minimumStatus);
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidStatusProvider(): iterable
    {
        yield 'unknown status' => ['hacker'];
        yield 'number' => [5];
        yield 'array' => [['admin']];
        yield 'null' => [null];
    }

    #[DataProvider('invalidStatusProvider')]
    public function testFromArrayReplacesAnInvalidStatusWithNobody(mixed $status): void
    {
        $this->assertSame('', Audience::fromArray(['status' => $status])->minimumStatus);
    }

    public function testFromArrayKeepsOnlyPositiveIntegerIds(): void
    {
        $audience = Audience::fromArray(['groups' => ['3', 3, 0, -2, 'a', null, '7', 2.5, [1]], 'users' => 'not a list']);

        $this->assertSame([3, 7], $audience->groups);
        $this->assertSame([], $audience->users);
    }

    public function testToArrayGivesBackWhatFromArrayRead(): void
    {
        $data = ['status' => 'normal', 'groups' => [2], 'users' => [5, 9]];

        $this->assertSame($data, Audience::fromArray($data)->toArray());
    }
}
