<?php

declare(strict_types=1);

use PHPForge\CodingStandard\Linter;
use Rector\CodingStyle\Rector\ArrowFunction\ArrowFunctionDelegatingCallToFirstClassCallableRector;

return Linter::AUTO->rector(__DIR__)
    ->withImportNames(importDocBlockNames: false)
    ->withSkip(
        [
            ArrowFunctionDelegatingCallToFirstClassCallableRector::class => [
                __DIR__ . '/tests/support/MockerExtension.php',
            ],
        ],
    );
