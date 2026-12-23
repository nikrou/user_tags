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

final class Admin
{
    public const string HELP_PAGE = 'user_tags_help';

    /**
     * @param list<array{NAME: string, URL: string}> $menu
     *
     * @return list<array{NAME: string, URL: string}>
     */
    public static function menuLinks(array $menu): array
    {
        $menu[] = ['NAME' => 'User Tags', 'URL' => USER_TAGS_ADMIN];

        return $menu;
    }

    /**
     * @param array<string, array{caption: string, url: string}> $sheets
     *
     * @return array<string, array{caption: string, url: string}>
     */
    public static function tagsTabsheet(array $sheets, ?string $id): array
    {
        if ($id !== 'tags') {
            return $sheets;
        }

        $sheets['user_tags_permissions'] = [
            'caption' => '<span class="icon-lock"></span>' . l10n('Permissions'),
            'url' => USER_TAGS_ADMIN . '-permissions',
        ];

        $count = (new PendingRepository())->count();
        $sheets['user_tags_pending'] = [
            'caption' => '<span class="icon-clock"></span>' . l10n('Pending') . ($count > 0 ? ' <span class="adminMenubarCounter">' . $count . '</span>' : ''),
            'url' => USER_TAGS_ADMIN . '-pending',
        ];

        return $sheets;
    }

    public static function pendingNotice(): void
    {
        global $page;

        if ($page['page'] !== 'intro') {
            return;
        }

        $count = (new PendingRepository())->count();
        if ($count > 0) {
            $page['messages'][] = l10n('Tags')
                . '<a href="' . USER_TAGS_ADMIN . '-pending"><i class="icon-tags"></i>'
                . l10n_dec('%d proposal waiting for validation', '%d proposals waiting for validation', $count)
                . ' <i class="icon-right"></i></a>';
        }
    }

    public static function help(string $content, string $page): string
    {
        if ($page !== self::HELP_PAGE) {
            return $content;
        }

        return (string) load_language('help/' . self::HELP_PAGE . '.html', USER_TAGS_REALPATH, ['return' => true, 'force_fallback' => 'en_UK']);
    }
}
