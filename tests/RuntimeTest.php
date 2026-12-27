<?php

declare(strict_types=1);

namespace yii2\extensions\roadrunner\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group, TestWith};
use Spiral\RoadRunner\Http\PSR7WorkerInterface;
use Xepozz\InternalMocker\MockerState;
use yii2\extensions\roadrunner\{RoadRunner, Runtime};
use yii2\extensions\roadrunner\tests\provider\RuntimeProvider;
use yii2\extensions\roadrunner\tests\support\TestCase;

use function array_map;
use function date;
use function dirname;
use function fclose;
use function fgets;
use function file_get_contents;
use function getenv;
use function getmypid;
use function is_resource;
use function json_encode;
use function microtime;
use function proc_close;
use function proc_open;
use function proc_terminate;
use function putenv;
use function stream_socket_get_name;
use function stream_socket_server;
use function trim;

use const JSON_THROW_ON_ERROR;
use const PHP_BINARY;

/**
 * Unit tests for the {@see Runtime} description of the server, against a process that answers as RoadRunner does.
 *
 * {@see RuntimeProvider} for test case data providers.
 */
#[Group('roadrunner')]
final class RuntimeTest extends TestCase
{
    /**
     * Variables that the provider reads, with their values before each test.
     *
     * @var array<string, false|string>
     */
    private array $environment = [];

    /**
     * @var resource|null Process that plays the RPC server.
     */
    private $server = null;

    /**
     * @var resource|null Output of the process that plays the RPC server.
     */
    private $serverOutput = null;

    public function testListsWorkersReportedByRpcServer(): void
    {
        $pid = (int) getmypid();

        $this->startServer('answer', [[$pid, 'working', 42, 104_910_029, 1.26], [$pid + 1, 'ready', 0, 104_805_171, 0]]);

        $facts = $this->runtime()->getDetails();

        self::assertSame(
            [
                'RoadRunner' => [
                    'Worker transport' => 'pipes',
                    'RPC server' => 'available',
                ],
            ],
            $facts['sections'],
            'Answer must be reported.',
        );
        self::assertSame(
            [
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
                    'rows' => [
                        [
                            $pid,
                            true,
                            'working',
                            42,
                            100.1,
                            1.3,
                            date('Y-m-d H:i:s', 1_787_529_600),
                        ],
                        [
                            $pid + 1,
                            false,
                            'ready',
                            0,
                            99.9,
                            0.0,
                            date('Y-m-d H:i:s', 1_787_529_600),
                        ],
                    ],
                ],
            ],
            $facts['tables'] ?? null,
            'Each worker must fill one row.',
        );
    }

    public function testProvidesTheLogo(): void
    {
        self::assertSame(
            file_get_contents(dirname(__DIR__) . '/resources/logo.svg'),
            $this->runtime()->getLogo(),
            'Debugger must get the packaged file.',
        );
    }

    #[DataProviderExternal(RuntimeProvider::class, 'failedCalls')]
    public function testReportsFailedCallInsteadOfTable(string $behavior, string $expected): void
    {
        $this->startServer($behavior, []);

        $start = microtime(true);

        $facts = $this->runtime()->getDetails();

        self::assertLessThan(
            1.9,
            microtime(true) - $start,
            'Wait must end after one second.',
        );
        self::assertSame(
            [
                'Worker transport' => 'pipes',
                'RPC server' => $expected,
            ],
            $facts['sections']['RoadRunner'],
            'Reason must be reported.',
        );
        self::assertArrayNotHasKey(
            'tables',
            $facts,
            'No worker is known.',
        );
    }

    public function testReportsMissingMemoryForAnswer(): void
    {
        $this->startServer('answer', []);

        MockerState::addCondition(
            'yii2\\extensions\\roadrunner',
            'fopen',
            [
                'php://memory',
                'w+b',
                false,
                null,
            ],
            false,
        );

        $facts = $this->runtime()->getDetails();

        self::assertSame(
            [
                'Worker transport' => 'pipes',
                'RPC server' => 'unavailable: No memory for the answer.',
            ],
            $facts['sections']['RoadRunner'],
            'Reason must be reported.',
        );
        self::assertArrayNotHasKey(
            'tables',
            $facts,
            'No worker is known.',
        );
    }

    public function testReportsRefusedConnection(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');

        self::assertIsResource(
            $server,
            'Free port must be found.',
        );

        putenv('RR_RPC=tcp://' . stream_socket_get_name($server, false));
        fclose($server);

        self::assertStringStartsWith(
            'unavailable: Connection failed: ',
            $this->runtime()->getDetails()['sections']['RoadRunner']['RPC server'],
            'Refusal must be reported without a PHP warning.',
        );
    }

    #[TestWith(['3.5.0'], 'known')]
    #[TestWith([null], 'unknown')]
    public function testReportsServerVersion(string|null $version): void
    {
        putenv($version === null ? 'RR_VERSION' : "RR_VERSION={$version}");

        self::assertSame(
            $version,
            $this->runtime()->getVersion(),
            'Version must be that of the server.',
        );
        self::assertSame(
            'RoadRunner',
            $this->runtime()->getName(),
            'Server must be named.',
        );
    }

    #[TestWith([null], 'missing')]
    #[TestWith([''], 'empty')]
    public function testReportsServerWithoutRpc(string|null $address): void
    {
        putenv($address === null ? 'RR_RPC' : "RR_RPC={$address}");
        putenv('RR_RELAY=tcp://127.0.0.1:7000');

        self::assertSame(
            [
                'sections' => [
                    'RoadRunner' => [
                        'Worker transport' => 'tcp',
                        'RPC server' => 'not configured',
                    ],
                ],
            ],
            $this->runtime()->getDetails(),
            'No address of the server must be shown.',
        );
    }

    public function testRunnerRegistersRuntime(): void
    {
        $this->psr7Worker = self::createStub(PSR7WorkerInterface::class);

        $app = $this->application();

        (new RoadRunner($app))->run();

        $runtime = $app->get('runtime');

        self::assertInstanceOf(
            Runtime::class,
            $runtime,
            'Debugger must find the runtime.',
        );
        self::assertTrue(
            $runtime->isWorker(),
            'RoadRunner always keeps the process.',
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $names = ['RR_RELAY', 'RR_RPC', 'RR_VERSION'];

        foreach ($names as $name) {
            $this->environment[$name] = getenv($name);
        }

        putenv('RR_RELAY=pipes');
        putenv('RR_RPC');
    }

    protected function tearDown(): void
    {
        if (is_resource($this->serverOutput)) {
            fclose($this->serverOutput);
        }

        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
        }

        foreach ($this->environment as $name => $value) {
            putenv($value === false ? $name : "{$name}={$value}");
        }

        parent::tearDown();
    }

    private function runtime(): Runtime
    {
        return new Runtime($this->application());
    }

    /**
     * Starts the process that answers one call, and points `RR_RPC` at it.
     *
     * @param string $behavior Behavior of `tests/support/rpc-server.php`.
     * @param list<array{int, string, int, int, float|int}> $workers Process ID, status, requests, memory in bytes and
     * CPU share of each worker.
     */
    private function startServer(string $behavior, array $workers): void
    {
        $answer = array_map(
            static fn(array $worker): array => [
                'pid' => $worker[0],
                'status' => 1,
                'numExecs' => $worker[2],
                'created' => 1_787_529_600_000_000_000,
                'memoryUsage' => $worker[3],
                'CPUPercent' => $worker[4],
                'command' => '',
                'statusStr' => $worker[1],
            ],
            $workers,
        );

        $server = proc_open(
            [
                PHP_BINARY,
                __DIR__ . '/support/rpc-server.php',
                $behavior,
                json_encode(['workers' => $answer], JSON_THROW_ON_ERROR),
            ],
            [1 => ['pipe', 'w']],
            $pipes,
        );

        self::assertIsResource(
            $server,
            'Server process must start.',
        );
        self::assertIsResource(
            $pipes[1] ?? null,
            'Server process must have an output.',
        );

        $this->server = $server;
        $this->serverOutput = $pipes[1];

        putenv('RR_RPC=tcp://127.0.0.1:' . trim((string) fgets($pipes[1])));
    }
}
