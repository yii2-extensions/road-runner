<!-- markdownlint-disable MD041 -->
<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_dark.svg">
        <source media="(prefers-color-scheme: light)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg">
        <img src="https://www.yiiframework.com/image/design/logo/yii3_full_for_dark.svg" alt="Yii Framework" width="80%">
    </picture>
    <h1 align="center">RoadRunner</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/yii2-extensions/road-runner/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-extensions/road-runner/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://codecov.io/github/yii2-extensions/road-runner" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/yii2-extensions/road-runner.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://dashboard.stryker-mutator.io/reports/github.com/yii2-extensions/road-runner/main" target="_blank">
        <img src="https://img.shields.io/endpoint?style=for-the-badge&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fyii2-extensions%2Froad-runner%2Fmain" alt="Mutation Testing">
    </a>
    <a href="https://github.com/yii2-extensions/road-runner/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-extensions/road-runner/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>Run your Yii2 applications on the RoadRunner application server</strong><br>
    <em>Each worker boots Yii once, on top of the PSR-7 bridge, with the worker pool of the server</em>
</p>

## Features

<picture>
    <source media="(min-width: 768px)" srcset="https://raw.githubusercontent.com/yii2-extensions/road-runner/main/docs/svgs/features.svg">
    <img src="https://raw.githubusercontent.com/yii2-extensions/road-runner/main/docs/svgs/features-mobile.svg" alt="Feature Overview" style="width: 100%;">
</picture>

## Installation

```bash
composer require yii2-extensions/road-runner:^0.7 httpsoft/http-message:^1.1
```

Register the
[HTTP worker and message factories](https://github.com/yii2-extensions/road-runner/blob/main/docs/configuration.md#http-worker-and-message-factories)
in `config/web.php`. Keep your routes and secret `request.cookieValidationKey`. See the
[installation guide](https://github.com/yii2-extensions/road-runner/blob/main/docs/installation.md) for the required PHP
extensions and server versions.

### Basic Usage

Save the worker in `web/index.php`. For the Yii `22.0` template, use `public/index.php` and change both paths in
`.rr.yaml`. To keep a classic PHP entry point, save the worker separately as `web/worker.php` and update
`server.command`.

```php
<?php

declare(strict_types=1);

use yii2\extensions\psrbridge\http\Application;
use yii2\extensions\roadrunner\RoadRunner;

ini_set('session.use_cookies', '0');

define('YII_DEBUG', filter_var(getenv('YII_DEBUG'), FILTER_VALIDATE_BOOLEAN));
define('YII_ENV', getenv('YII_ENV') ?: 'prod');

require dirname(__DIR__) . '/vendor/autoload.php';
if (!class_exists(Yii::class)) {
    require dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';
}

$config = require dirname(__DIR__) . '/config/web.php';

exit((new RoadRunner(new Application($config)))->run());
```

### RoadRunner configuration

Save this `.rr.yaml` in the project root for RoadRunner `3.6.0`.

```yaml
version: "3"
rpc:
    listen: "tcp://127.0.0.1:6001"
server:
    command: "php web/index.php"
    relay: pipes
http:
    address: "127.0.0.1:8080"
    middleware: [static, compression]
    static:
        dir: web
        forbid: [".php", ".htaccess"]
    pool:
        num_workers: 1
        supervisor:
            max_worker_memory: 100
```

### Start the server

```bash
vendor/bin/rr get-binary --filter=3.6.0 --no-config
./rr --version
./rr serve -p
```

Open <http://127.0.0.1:8080/> or the address set in `http.address`. The `-p` option writes the PID file that `./rr stop`
reads. See the [worker examples](https://github.com/yii2-extensions/road-runner/blob/main/docs/examples.md) for
debugging and file uploads.

## Benchmark

A local client sent 48 requests/s to `GET /orders?page=2` across 96 authenticated sessions. RoadRunner `3.6.0` used two
PHP workers. The client, PHP `8.5.14`, PostgreSQL and Valkey shared a Ryzen 5 5600X. OPcache was on and JIT was off.

| Yii          | Adapter | PSR Bridge | p50 (ms) | p95 (ms) | p99 (ms) | CPU (ms/response) | PSS (MiB) |
| ------------ | ------- | ---------- | -------: | -------: | -------: | ----------------: | --------: |
| `2.0.56`     | `0.7.0` | `0.7.0`    |     2.49 |     2.88 |     3.76 |              1.70 |     155.6 |
| `2.0.56`     | `0.6.3` | `0.6.2`    |     2.51 |     2.97 |     4.23 |              1.72 |     155.3 |
| `22.0.x-dev` | `0.7.0` | `0.7.0`    |     2.49 |     2.87 |     3.64 |              1.71 |     155.6 |
| `22.0.x-dev` | `0.6.3` | `0.6.2`    |     2.49 |     2.88 |     3.75 |              1.71 |     155.5 |

Each row shows the median across four 30-second runs. CPU time and proportional set size (PSS) include RoadRunner and
PHP. All 23,040 responses passed validation and arrived within 30 seconds. The highest median p99 was 4.23 ms on Yii
`2.0.56` with adapter `0.6.3`. See the
[methodology and results](https://github.com/yii2-extensions/road-runner/blob/main/docs/benchmark.md) for the SQL, all
three rates and the paired release comparison.

## Documentation

Set up a RoadRunner worker, configure the bridge and check the application.

- 📚 [Installation Guide](https://github.com/yii2-extensions/road-runner/blob/main/docs/installation.md)
- ⚙️ [Configuration Guide](https://github.com/yii2-extensions/road-runner/blob/main/docs/configuration.md)
- 💡 [Worker Examples](https://github.com/yii2-extensions/road-runner/blob/main/docs/examples.md)
- 🔄 [Upgrade Guide](UPGRADE.md)
- 📊 [Benchmark](https://github.com/yii2-extensions/road-runner/blob/main/docs/benchmark.md)
- 🧪 [Testing Guide](https://github.com/yii2-extensions/road-runner/blob/main/docs/testing.md)

The guides and the [API reference](https://yii2-framework.github.io/docs/extensions/road-runner/reference/) generated
from the PHPDoc in `src/` are published at <https://yii2-framework.github.io/docs/extensions/road-runner/>.

## AI assistance

AI agents: read the [documentation index](https://yii2-framework.github.io/docs/llms.txt) and fetch the Markdown version
of a page by appending `index.md` to its URL. The
[AI agents guide](https://yii2-framework.github.io/docs/project/ai-agents/) covers skill installation, client setup and
verification.

- 🤖 [`yii2-roadrunner-worker` skill](https://github.com/yii2-extensions/road-runner/blob/main/docs/agents.md):
  RoadRunner worker and PSR-7 factory registration, the `handle()`, `respond()` and `finalize()` loop, streaming
  failures, memory recycling and request isolation.
- 🧭 [`yii2-framework` skill](https://yii2-framework.github.io/docs/guide/skills/yii2-framework/): Yii 22.0 application
  conventions.

The hosted documentation covers Yii 22.0. If it does not match the installed revision or is unavailable, use the
[repository guides](#documentation), the [skill source](skills/yii2-roadrunner-worker/SKILL.md), the source PHPDoc and
the [changelog](CHANGELOG.md).

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.4-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.4/en.php)
[![Yii 2.0.56+](https://img.shields.io/badge/%3E%3D2.0.56-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/releases/tag/2.0.56)
[![Yii 22.0.x](https://img.shields.io/badge/22.0.x-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/tree/22.0)
[![Latest Stable Version](https://img.shields.io/packagist/v/yii2-extensions/road-runner.svg?style=for-the-badge&logo=packagist&logoColor=white&label=Stable)](https://packagist.org/packages/yii2-extensions/road-runner)
[![Total Downloads](https://img.shields.io/packagist/dt/yii2-extensions/road-runner.svg?style=for-the-badge&logo=composer&logoColor=white&label=Downloads)](https://packagist.org/packages/yii2-extensions/road-runner)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/yii2-extensions/road-runner/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/yii2-extensions/road-runner/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/yii2-extensions/road-runner/actions/workflows/quality.yml)
[![StyleCI](https://img.shields.io/badge/dynamic/xml?url=https%3A%2F%2Fgithub.styleci.io%2Frepos%2F1029366421%2Fshield%3Fbranch%3Dmain&query=%2F%2F*%5Blocal-name%28%29%3D%27text%27%5D%5B2%5D&label=StyleCI&style=for-the-badge&logo=github&logoColor=white&color=4F5D95)](https://github.styleci.io/repos/1029366421?branch=main)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/yii2-extensions/road-runner/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/yii2-extensions/road-runner)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/yii2-extensions/road-runner/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/yii2-extensions/road-runner/actions/workflows/security.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## Our social networks

[![Follow on X](https://img.shields.io/badge/-Follow%20on%20X-1DA1F2.svg?style=for-the-badge&logo=x&logoColor=white&labelColor=000000)](https://x.com/Terabytesoftw)
[![Follow on Facebook](https://img.shields.io/badge/-Follow%20on%20Facebook-1877F2.svg?style=for-the-badge&logo=facebook&logoColor=white&labelColor=000000)](https://www.facebook.com/wilmer.arambula.9)
[![Join our Subreddit](https://img.shields.io/badge/-Join%20our%20Subreddit-FF4500.svg?style=for-the-badge&logo=reddit&logoColor=white&labelColor=000000)](https://www.reddit.com/r/Yii2/)
[![Join on Telegram](https://img.shields.io/badge/-Join%20on%20Telegram-26A5E4.svg?style=for-the-badge&logo=telegram&logoColor=white&labelColor=000000)](https://t.me/yii_framework_in_english)

## License

[![License](https://img.shields.io/badge/License-BSD--3--Clause-brightgreen.svg?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=555555)](LICENSE)
