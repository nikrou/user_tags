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
use UserTags\Admin;

final class AdminTest extends TestCase
{
    /**
     * @return iterable<string, array{string|null}>
     */
    public static function otherTabsheetProvider(): iterable
    {
        yield 'tabsheet of another page' => ['photo'];
        yield 'tabsheet without id' => [null];
    }

    #[DataProvider('otherTabsheetProvider')]
    public function testTagsTabsheetLeavesOtherTabsheetsUnchanged(?string $id): void
    {
        $sheets = ['edit' => ['caption' => 'Edit', 'url' => 'admin.php?page=plugin-other']];

        $this->assertSame($sheets, Admin::tagsTabsheet($sheets, $id));
    }
}
