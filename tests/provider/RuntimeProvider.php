<?php

declare(strict_types=1);

namespace yii2\extensions\frankenphp\tests\provider;

/**
 * Data provider for {@see \yii2\extensions\frankenphp\tests\RuntimeTest} test cases.
 */
final class RuntimeProvider
{
    /**
     * @return array<string, array{int, string|null, array<string, int|string>}>
     */
    public static function requestLimits(): array
    {
        $script = 'Worker script ends after (runner limit)';
        $thread = 'PHP thread restarts after (FRANKENPHP_MAX_REQUESTS)';

        return [
            'both limits' => [500, '2000', [$script => 500, $thread => '2000']],
            'runner limit below one' => [0, null, [$script => 1]],
            'runner limit only' => [500, null, [$script => 500]],
            'thread never restarts' => [500, '0', [$script => 500, $thread => 'never']],
        ];
    }
}
