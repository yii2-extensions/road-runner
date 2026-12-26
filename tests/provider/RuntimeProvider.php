<?php

declare(strict_types=1);

namespace yii2\extensions\roadrunner\tests\provider;

/**
 * Data provider for {@see \yii2\extensions\roadrunner\tests\RuntimeTest} test cases.
 */
final class RuntimeProvider
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function failedCalls(): array
    {
        return [
            'connection closed' => [
                'close',
                'unavailable: No complete answer.',
            ],
            'incomplete answer' => [
                'truncate',
                'unavailable: No complete answer.',
            ],
            'no answer' => [
                'silent',
                'unavailable: No complete answer.',
            ],
            'rejected call' => [
                'error',
                "unavailable: Error 'unknown plugin' on yii2\\extensions\\roadrunner\\RpcRelay",
            ],
        ];
    }
}
