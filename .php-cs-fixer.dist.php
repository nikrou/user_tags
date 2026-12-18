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

$header = <<<'EOF'
This file is part of user_tags package

Copyright(c) Nicolas Roudaire  https://www.phyxo.net/
Licensed under the GPL version 2.0 license.

For the full copyright and license information, please view the COPYING
file that was distributed with this source code.
EOF;

$finder = PhpCsFixer\Finder::create()
    ->in(__DIR__)
    ->exclude(['bin', 'assets/node_modules', 'target'])
    ->append([__FILE__]);

// Piwigo reads the plugin header in the first lines of main.inc.php (autoupdate_plugin()),
// so header_comment must not put the copyright header before it.
// The VS Code extension junstyle.php-cs-fixer formats a copy in the system temp directory,
// so the file is recognised by its name, not by its full path.
$policy = new class implements PhpCsFixer\Config\RuleCustomisationPolicyInterface {
    public function getPolicyVersionForCache(): string
    {
        return hash_file('xxh128', __FILE__) ?: throw new RuntimeException('Cannot read ' . __FILE__);
    }

    public function getRuleCustomisers(): array
    {
        return [
            'header_comment' => static fn (SplFileInfo $file): bool => $file->getFilename() !== 'main.inc.php',
        ];
    }
};

$config = new PhpCsFixer\Config();

return $config
    ->setRules([
        'header_comment' => ['comment_type' => 'comment', 'header' => $header, 'location' => 'after_open', 'separate' => 'bottom'],
        '@Symfony' => true,
        'yoda_style' => false,
        'blank_line_after_opening_tag' => false,
        'no_leading_import_slash' => false,
        'global_namespace_import' => false,
        'concat_space' => ['spacing' => 'one'],
        'increment_style' => ['style' => 'post'],
        'phpdoc_to_comment' => false,
    ])
    ->setFinder($finder)
    ->setRuleCustomisationPolicy($policy);
