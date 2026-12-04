---
name: yii2-roadrunner-worker
description: Integrate yii2-extensions/road-runner with a Yii PSR Bridge application, including worker factories, response finalization, streaming failures, memory recycling, request isolation, and runtime checks. Not for FrankenPHP or other runtimes, Yii applications served without the bridge, RoadRunner server plugin tuning beyond the worker entry point, or changes to this package's own source.
license: BSD-3-Clause
---

# Integrate the Yii RoadRunner worker

Use `yii2\extensions\roadrunner\RoadRunner` with `yii2\extensions\psrbridge\http\Application`. Check the installed
package revisions and Composer requirements before copying examples. The adapter requires PHP 8.3+, Yii
`~2.0.55 || ^22.0@dev`, and PSR Bridge's `finalize()` lifecycle.

## Read the relevant contract

Resolve RoadRunner and PSR Bridge independently from the code in use. For a live checkout or path install, use its
current files and Git state. Otherwise use Composer's installed path and verified reference, not the lockfile or a
branch alias alone. Use docs for that revision; if no match is available, use the local source, PHPDoc and changelog.

Prefer matching supplied or checkout guides. If an archive excludes `docs/`, read these files at the resolved reference
in <https://github.com/yii2-extensions/road-runner>:

- `docs/installation.md`: package and binary setup.
- `docs/configuration.md`: worker factories, sessions, and response lifecycle.
- `docs/testing.md`: package checks and server smoke tests.

Check the RoadRunner binary version separately from the Composer adapter. Before upgrading, read the installation guide
and `UPGRADE.md` from the target adapter revision, not the version currently installed.

Read the bridge's source or corresponding guide for exact request, cookie, upload, and stream behavior. Avoid
substituting another runtime's APIs or loading unrelated guides.

## Configure the application and worker

Supply a PSR-7/PSR-17 implementation. Register response, server-request, stream, and uploaded-file factories in the
bridge application's container configuration. Register `Spiral\RoadRunner\Http\PSR7WorkerInterface` with `PSR7Worker`,
passing `Worker::create()` and the server-request, stream, and uploaded-file factories in that order. The runner
resolves the worker when `run()` starts; the bridge configures the container during construction. Create the worker in a
container closure, not while the configuration file loads: `Worker::create()` sends later buffered output such as `echo`
to `STDERR` for any process that loads the file. Before `run()` resolves it, and for direct writes such as
`fwrite(STDOUT, ...)` at any time, nothing is redirected: keep them off standard output.

Reuse the application across requests and let the bridge recreate request-sensitive components. Keep request, response,
error handler, session, and user instances out of `persistentComponents`. Preserve cookie validation, configure its
secret key, and disable native PHP session cookie output before sessions open. `useSession=false` allows lazy opening;
the bridge still selects or clears the current visitor's session ID on each request. Use bridge `http\UploadedFile` for
model uploads and validate files before saving to server-controlled paths. For form parsing and multipart behavior,
consult the matching configuration guide before changing the bridge or enabling `raw_body`.

Restrict `logVars` on every log target. In a worker `$_SERVER` also holds the environment inherited from `rr serve`, and
Yii's default log context writes it, credentials included, with each logged error; the default `maskVars` does not cover
it.

The worker has no `SCRIPT_NAME`, so the bridge's script URL is empty. Enable pretty URLs with `showScriptName` off, or
set `request.scriptUrl`; otherwise the home URL is empty and `goHome()` redirects to the current URL.

## Preserve delivery and recycling

`RoadRunner::run()` owns `handle(request)` -> `respond(response)` -> `finalize(success)`. Do not wrap it in another
finalizer or invoke Yii response `send()`. `Yii::$app->end()`, which core Pjax calls, returns its response through
`handle()` from PSR Bridge `0.5.1`; with `0.5.0` it writes to standard output and exits the worker. Finalization runs
once in `finally`, with success set only after `respond()` returns without a retained stream failure. Failures that
escape `handle()` or `respond()` go to the worker's `error()` unless `respond()` throws a different exception while a
stream read failure is already retained. In that case, the runner calls `finalize(false)` and exits without reporting an
error or performing the shutdown handshake. The retained read failure propagates unless finalization also fails, in
which case the finalization error is primary.

On the normal recycling path, finalization errors propagate after the shutdown handshake without a second response or
error report. A shutdown failure stays in the propagated exception's previous chain. Memory is checked after success and
reported failures.

Keep streams alive until emission finishes; use the PSR worker's `chunkSize` when streaming large bodies. A `clean()`
result of `true` means allocated memory reached 90% of the limit (`setMemoryLimit()` or PHP `memory_limit`) or cleanup
failed in an earlier `finalize()` call. Mark the worker for recycling, then decline each pending dispatch with `stop()`
before application handling so RoadRunner can retry it in another worker. Continue receiving until `waitRequest()`
returns `null`. Keep worker stdout free of application output that could corrupt the transport protocol.

## Intended behavior

These look like bugs and are package contracts; do not "fix" them in the runner or the application:

- On the normal recycling path, `run()` keeps looping and calls `stop()` for every later dispatch without handling it,
  until `waitRequest()` returns `null`. It does not exit early or handle one more request.
- A finalization failure, such as an after-send handler that throws, is not reported through `error()` and sends no
  second response. `run()` propagates it instead of returning `0` (`ServerExitCode::OK`).
- A stream `read()` or `eof()` failure after the first chunk was sent is consumed by RoadRunner's chunked emitter.
  `ResponseBody` retains it, the attempt is finalized with `false`, memory is not checked, and the exception is rethrown
  after the shutdown handshake if `respond()` returns. If emitting the closing frame also throws, the runner skips the
  handshake and keeps that transport failure in the read exception's chain. In either case, a finalization failure on
  the same attempt becomes primary with the read failure as its previous exception. A failure before any chunk escapes
  `respond()` and is reported through `error()`. Buffered emission also reports a read failure instead of silently
  responding with an empty body.
- The worker error text is `['<class>'] '<message>' in '<file>:<line>'`, a `Stack trace:` line and the quoted trace.
  Keep that format; it is the adapter's diagnostic contract.
- The bridge's `handle()` renders action exceptions as error responses, so `error()` is reserved for failures that
  escape `handle()` or `respond()`.

`ResponseBody` is the stream decorator the runner wraps around each response body. It delegates stream operations and
retains failures from `read()`, `eof()`, `getContents()` and string conversion. String conversion rewinds only seekable
streams and reads their contents without delegating to the wrapped stream's string conversion, which can conceal a
failure. Applications do not construct it.

## Verify the result

Run applicable package and application tests. Exercise consecutive visitors, missing/tampered/malformed session cookies,
an upload followed by no upload, emission success/failure, and after-send failure. Confirm finalization runs once and
after-send follows successful emission only. Verify stream bytes and worker recycling when relevant. A mocked worker
does not prove a running server integration: report the missing binary or fixture if a RoadRunner smoke test cannot run.
Skill installation, client discovery, activation, and functional results are separate checks.
