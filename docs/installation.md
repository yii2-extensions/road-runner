# Installation guide

## Requirements

- PHP `8.4` or higher with `sockets`, `filter`, and `mbstring` enabled.
- Composer.
- RoadRunner `^3.3.2` with HTTP support.
- Yii `~2.0.56 || ^22.0@dev`. Check the selected framework's PHP requirements too.
- A PSR-7/PSR-17 implementation, such as HttpSoft, Nyholm, Guzzle PSR-7, or Laminas Diactoros.

## Install

The examples use HttpSoft. Reuse an existing compatible message implementation if the application already has one.

```bash
composer require yii2-extensions/road-runner:^0.7 httpsoft/http-message:^1.1
```

Keep Composer's advisory blocking enabled. Review the resolved dependencies, retain `composer.lock`, and run
`composer audit`. Do not disable advisory checks to force an older Yii installation.

Register the [HTTP worker and message factories](configuration.md#http-worker-and-message-factories), configure cookies
and sessions, and create the [entry point and `.rr.yaml`](../README.md#basic-usage).

## Start RoadRunner

From the application root, install the server used in the [README configuration](../README.md#roadrunner-configuration)
and start it.

```bash
vendor/bin/rr get-binary --filter=3.6.0 --no-config
./rr --version
./rr serve -p
```

The [RoadRunner `3.6.0` example](https://github.com/roadrunner-server/roadrunner/blob/v3.6.0/.rr.yaml#L658-L668) uses
the `compression` middleware. If you run
[RoadRunner `3.3.2`](https://github.com/roadrunner-server/roadrunner/blob/v3.3.2/.rr.yaml), use `gzip` in its place.

Check the version printed by `./rr --version`. Composer installs the PHP packages. You still need to start the server.
The `-p` option writes the `.pid` file that `./rr stop` reads. If you started RoadRunner without `-p`, stop it with
Ctrl+C. Keep `.pid` out of version control and keep the worker's protocol channel free of `echo`, debug dumps and
accidental output.

[Back to documentation](../README.md#documentation)
