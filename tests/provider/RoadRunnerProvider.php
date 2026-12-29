<?php

declare(strict_types=1);

namespace yii2\extensions\roadrunner\tests\provider;

use yii2\extensions\roadrunner\tests\RoadRunnerTest;

/**
 * Data provider for {@see RoadRunnerTest} test cases.
 */
final class RoadRunnerProvider
{
    /**
     * @return array<string, array{int, string, bool, 3?: bool, 4?: bool}>
     */
    public static function streamingFailures(): array
    {
        return [
            'complete stream' => [0, 'read', false],
            'first read' => [1, 'read', false],
            'second read' => [2, 'read', false],
            'end check' => [2, 'eof', false],
            'second read and finalization' => [2, 'read', true],
            'second read and shutdown' => [2, 'read', false, true],
            'second read, finalization and shutdown' => [2, 'read', true, true],
            'second read and closing frame' => [2, 'read', false, false, true],
            'second read, finalization and closing frame' => [2, 'read', true, false, true],
            'end check and closing frame' => [2, 'eof', false, false, true],
        ];
    }
}
