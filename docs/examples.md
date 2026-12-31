# Worker examples

## Entry script

Use the [basic usage](../README.md#basic-usage) entry point with the
[RoadRunner configuration](../README.md#roadrunner-configuration), after registering the
[HTTP worker and message factories](configuration.md#http-worker-and-message-factories). Set the request's secret
`cookieValidationKey` in `config/web.php` and keep the application's routes and identity configuration.

The runner owns `handle()` -> `respond()` -> `finalize(success)` and finalizes exactly once in `finally`. After-send
runs only after successful emission. Do not call `finalize()` again from application event handlers or mix Yii
`run()`/`Response::send()` into this loop. See
[response lifecycle and recycling](configuration.md#response-lifecycle-and-recycling).

## Development and debugging

For Yii `22.0`, install the debug module to inspect request timings and the
[Runtime panel](configuration.md#runtime-panel-of-the-debugger).

```bash
composer require --dev yii2-extensions/debug:^0.4
```

Set `YII_ENV=dev` and `YII_DEBUG=1` for the development worker. In `config/web.php`, add the module before the
configuration array is returned.

```php
<?php

declare(strict_types=1);

use yii\debug\Module;

if (YII_ENV_DEV) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => Module::class,
        // Add your IP address here if you connect from another machine.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}
```

## Memory and recycling

```php
use yii2\extensions\psrbridge\http\Application;
use yii2\extensions\roadrunner\RoadRunner;

$app = new Application($config);
$app->setMemoryLimit(256 * 1024 * 1024);

exit((new RoadRunner($app))->run());
```

`clean()` triggers recycling at 90% of the configured threshold; without `setMemoryLimit()`, the bridge reads PHP's
`memory_limit`. When recycling is needed, the runner declines every later dispatch before application handling, so
RoadRunner retries each one in a fresh worker. RoadRunner's `max_worker_memory` pool setting is a separate supervisor
limit. RoadRunner also supports a [request limit](benchmark.md#server-configuration) through `http.pool.max_jobs`.

## Sessions and persistent components

```php
$config['components']['session']['useCookies'] = false;
$config['components']['session']['useStrictMode'] = true;
$config['persistentComponents'] = ['db', 'cache'];
```

Lazy sessions remain isolated per visitor. Keep cookie validation enabled with its secret key, and keep `request`,
`response`, `errorHandler`, `session` and `user` out of `persistentComponents`. See
[cookies, lazy sessions, and persistent components](configuration.md#cookies-lazy-sessions-and-persistent-components).

## Uploads and streaming downloads

Use `yii2\extensions\psrbridge\http\UploadedFile` to read the PSR-7 upload. Upload state resets before each request.
Create `@runtime/uploads` outside the public directory and validate file size and content with your upload model before
saving. The action reports whether the file was saved.

```php
<?php

declare(strict_types=1);

namespace app\controllers;

use yii\web\{Controller, Response};
use yii2\extensions\psrbridge\http\UploadedFile;

final class FileController extends Controller
{
    public function actionUpload(): Response
    {
        $file = UploadedFile::getInstanceByName('avatar');

        // Validate the upload first. Choose the storage name on the server.
        $saved = $file !== null
            && $file->error === UPLOAD_ERR_OK
            && $file->saveAs('@runtime/uploads/' . bin2hex(random_bytes(16)) . '.bin');

        return $this->asJson(['saved' => $saved]);
    }
}
```

Keep response streams open until `respond()` finishes. For large seekable downloads, configure `PSR7Worker::$chunkSize`
instead of casting the response body to a string; keep the default buffered output for non-seekable bodies such as
pipes.

[Back to documentation](../README.md#documentation)
