<?php

declare(strict_types=1);

namespace yii2\extensions\roadrunner;

use Spiral\Goridge\RPC\RPC;
use Spiral\RoadRunner\Informer\Worker;
use Spiral\RoadRunner\WorkerPool;
use Throwable;
use yii2\extensions\psrbridge\runtime\{AbstractRuntime, RuntimeLogoInterface};

use function array_map;
use function array_values;
use function dirname;
use function explode;
use function file_get_contents;
use function getenv;
use function intdiv;
use function round;

/**
 * Describes the RoadRunner server to a debugger.
 *
 * Of the environment it reads only `RR_RELAY`, `RR_RPC` and `RR_VERSION`, which RoadRunner sets for its workers.
 * {@see RoadRunner::run()} registers it; applications do not construct it.
 */
final class Runtime extends AbstractRuntime implements RuntimeLogoInterface
{
    /**
     * Returns the transport of the worker and the pool of HTTP workers.
     *
     * The pool comes from the RPC server of RoadRunner, over a connection opened for the call. When the server is not
     * configured or does not answer in time, the `RPC server` value says so and the table is missing.
     *
     * @return array{
     *   sections: array{RoadRunner: array{'Worker transport': string, 'RPC server': string}},
     *   tables?: array{'HTTP workers': array{columns: list<string>, rows: list<list<bool|float|int|string>>}},
     * } Transport, state of the RPC server and, when it answers, one row per worker.
     */
    public function getDetails(): array
    {
        // the scheme names the transport; the rest is an address.
        $relay = explode(':', (string) getenv('RR_RELAY'))[0];

        $address = (string) getenv('RR_RPC');

        if ($address === '') {
            return [
                'sections' => [
                    'RoadRunner' => [
                        'Worker transport' => $relay,
                        'RPC server' => 'not configured',
                    ],
                ],
            ];
        }

        try {
            $workers = (new WorkerPool(new RPC(new RpcRelay($address))))->getWorkers('http')->getWorkers();
        } catch (Throwable $e) {
            return [
                'sections' => [
                    'RoadRunner' => [
                        'Worker transport' => $relay,
                        'RPC server' => "unavailable: {$e->getMessage()}",
                    ],
                ],
            ];
        }

        $pid = getmypid();

        return [
            'sections' => [
                'RoadRunner' => [
                    'Worker transport' => $relay,
                    'RPC server' => 'available',
                ],
            ],
            'tables' => [
                'HTTP workers' => [
                    'columns' => [
                        'PID',
                        'This worker',
                        'Status',
                        'Requests',
                        'Memory (MiB)',
                        'CPU (%)',
                        'Started',
                    ],
                    'rows' => array_map(
                        static fn(Worker $worker): array => [
                            $worker->pid,
                            $worker->pid === $pid,
                            $worker->status,
                            $worker->executions,
                            round($worker->memoryUsage / 1_048_576, 1),
                            round($worker->cpuUsage, 1),
                            date('Y-m-d H:i:s', intdiv($worker->createdAt, 1_000_000_000)),
                        ],
                        array_values($workers),
                    ),
                ],
            ],
        ];
    }

    /**
     * Returns the logo of RoadRunner as an SVG document.
     */
    public function getLogo(): string
    {
        return (string) file_get_contents(dirname(__DIR__) . '/resources/logo.svg');
    }

    /**
     * Returns the display name of the server.
     */
    public function getName(): string
    {
        return 'RoadRunner';
    }

    /**
     * Returns the version of the RoadRunner server, or `null` when the environment does not define it.
     */
    public function getVersion(): string|null
    {
        $version = getenv('RR_VERSION');

        return $version === false
            ? null
            : $version;
    }
}
