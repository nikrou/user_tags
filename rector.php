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

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([__DIR__,
    ])

    ->withSkip([
        __DIR__ . '/vendor',
        __DIR__ . '/bin',
        __DIR__ . '/assets/node_modules',
        __DIR__ . '/.dist',
        __DIR__ . '/target',
    ])

    ->withImportNames()

    ->withPhpSets();
