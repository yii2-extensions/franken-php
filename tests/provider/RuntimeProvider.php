<?php

declare(strict_types=1);

namespace yii2\extensions\frankenphp\tests\provider;

/**
 * Data provider for {@see \yii2\extensions\frankenphp\tests\RuntimeTest} test cases.
 */
final class RuntimeProvider
{
    /**
     * @return array<string, array{int, string|null, array<string, string>}>
     */
    public static function requestLimits(): array
    {
        return [
            'both limits' => [
                500,
                '2000',
                [
                    'Worker restart' => 'every 500 requests',
                    'Thread restart' => 'every 2000 requests',
                ],
            ],
            'runner limit below one' => [
                0,
                null,
                ['Worker restart' => 'every 1 requests'],
            ],
            'runner limit only' => [
                500,
                null,
                ['Worker restart' => 'every 500 requests'],
            ],
            'thread never restarts' => [
                500,
                '0',
                [
                    'Worker restart' => 'every 500 requests',
                    'Thread restart' => 'never',
                ],
            ],
        ];
    }
}
