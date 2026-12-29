<?php

declare(strict_types=1);

use Spiral\Goridge\{Frame, StreamRelay};

// Serves one RPC call as RoadRunner does, or fails as the first argument says. Prints its port once it listens.
require dirname(__DIR__, 2) . '/vendor/autoload.php';

/**
 * @var array{string, string, string} $arguments
 */
$arguments = $_SERVER['argv'] ?? [];

[, $behavior, $answer] = $arguments;

$server = stream_socket_server('tcp://127.0.0.1:0');

if ($server === false) {
    exit(1);
}

echo parse_url('tcp://' . stream_socket_get_name($server, false), PHP_URL_PORT), "\n";

$client = stream_socket_accept($server, 10);
$buffer = fopen('php://memory', 'w+b');

if ($client === false || $buffer === false) {
    exit(1);
}

$request = new StreamRelay($client, $client)->waitFrame();

/**
 * @var array{int, int} $options
 */
$options = $request->options;

// an unexpected call is answered with an error, so the caller reports it.
$isError = $behavior === 'error' || $request->payload !== 'informer.Workers"http"';

new StreamRelay($buffer, $buffer)->send(
    new Frame(
        substr((string) $request->payload, 0, $options[1]) . ($isError ? 'unknown plugin' : $answer),
        $options,
        $isError ? Frame::ERROR : Frame::CODEC_JSON,
    ),
);

$response = (string) stream_get_contents($buffer, null, 0);

match ($behavior) {
    'close' => null,
    'silent' => sleep(5),
    'truncate' => [fwrite($client, substr($response, 0, -1)), sleep(5)],
    default => fwrite($client, $response),
};
