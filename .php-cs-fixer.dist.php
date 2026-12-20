<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = Finder::create()
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/tests',
        __DIR__ . '/bin',
    ]);

return new Config()
    ->setRiskyAllowed(true)
    ->setCacheFile(__DIR__ . '/var/cache/.php-cs-fixer.cache')
    ->setUsingCache(false)
    ->setRules([
        '@auto' => true,
        '@auto:risky' => true,
        '@PhpCsFixer' => true,
        '@PhpCsFixer:risky' => true,

        'class_attributes_separation' => [
            'elements' => [
                'const' => 'only_if_meta',
                'property' => 'only_if_meta',
                'case' => 'only_if_meta',
                'trait_import' => 'only_if_meta',
                'method' => 'one',
            ],
        ],
        'concat_space' => [
            'spacing' => 'one',
        ],
        'explicit_string_variable' => false,
        'global_namespace_import' => [
            'import_classes' => true,
        ],
        'increment_style' => [
            'style' => 'post',
        ],
        'modernize_strpos' => true,
        'multiline_whitespace_before_semicolons' => true,
        'native_constant_invocation' => [
            'fix_built_in' => false,
            'include' => [],
            'scope' => 'all',
            'strict' => true,
        ],
        'native_function_invocation' => [
            'include' => [],
            'scope' => 'all',
            'strict' => true,
        ],
        'php_unit_data_provider_name' => false,
        'php_unit_internal_class' => false,
        'php_unit_test_class_requires_covers' => false,
        'phpdoc_annotation_without_dot' => false,
        'phpdoc_to_comment' => [
            'ignored_tags' => [
                'var',
                'phpstan-var',
                'see',
                'todo',
                'codeCoverageIgnore',
                'codeCoverageIgnoreStart',
                'codeCoverageIgnoreEnd',
            ],
        ],
        'phpdoc_types_order' => [
            'null_adjustment' => 'always_last',
        ],
        'statement_indentation' => [
            'stick_comment_to_next_continuous_control_statement' => false,
        ],
        'trailing_comma_in_multiline' => [
            'after_heredoc' => true,
            'elements' => [
                'arguments',
                'array_destructuring',
                'arrays',
                'match',
                'parameters',
            ],
        ],
        'yoda_style' => false,
    ])
    ->setFinder($finder);
