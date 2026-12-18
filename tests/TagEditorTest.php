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

use Closure;
use PHPUnit\Framework\TestCase;
use UserTags\TagEditor;

final class TagEditorTest extends TestCase
{
    private ?Closure $handler = null;

    protected function tearDown(): void
    {
        if ($this->handler !== null) {
            remove_event_handler('render_tag_name', $this->handler);
        }
    }

    public function testRenderTagNameAppliesTheEventHandlers(): void
    {
        $this->listen(static fn (string $name): string => strtoupper($name));

        $this->assertSame('VELO', TagEditor::renderTagName('velo'));
    }

    public function testRenderTagNameKeepsTheNameWhenAHandlerReturnsSomethingElseThanAString(): void
    {
        $this->listen(static fn (): null => null);

        $this->assertSame('velo', TagEditor::renderTagName('velo'));
    }

    private function listen(Closure $handler): void
    {
        $this->handler = $handler;
        add_event_handler('render_tag_name', $handler);
    }
}
