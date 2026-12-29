# Upgrade Guide

Each release lists first what every application has to do, then the cases that apply only to some applications. When
upgrading across several releases, apply them in order, oldest first. Every release of this package goes with the PSR
Bridge release of the same number; read its
[upgrade guide](https://github.com/yii2-extensions/psr-bridge/blob/main/UPGRADE.md) too.

## 0.7.0

### Every application (0.7.0)

1. Upgrade PHP to `8.4` or later for Composer, CLI commands and workers before updating the runner.
2. Apply the [PSR Bridge 0.7.0 guide](https://github.com/yii2-extensions/psr-bridge/blob/main/UPGRADE.md#070).

## 0.6.0

### Every application (0.6.0)

1. Update the runner and the bridge together, and Yii to `2.0.56` or later:

   ```bash
   composer require yii2-extensions/road-runner:^0.6 yii2-extensions/psr-bridge:^0.6 yiisoft/yii2:~2.0.56
   ```

   An application on Yii 22 replaces `yiisoft/yii2:~2.0.56` with `yiisoft/yii2:^22.0@dev`.

   If PSR Bridge is only a transitive dependency, update the runner alone and do not add a direct requirement.

2. Remove `useSession` from the application config. PSR Bridge 0.6 no longer has it, and while the key is there every
   request is answered with a `500` for `yii\base\UnknownPropertyException`. The session opens when the application
   first uses it.

3. Apply the [PSR Bridge 0.6.0 guide](https://github.com/yii2-extensions/psr-bridge/blob/main/UPGRADE.md#060). The
   worker entry script needs no change: the runner already passes a PSR-7 request to every `handle()` call.

### Only if the application does one of these (0.6.0)

- **Uses `yii\rbac\DbManager` with a cache and several workers.** It can serve stale roles and permissions; set the
  class of `authManager` to `yii2\extensions\psrbridge\rbac\DbManager`, as shown in
  [configuration](docs/configuration.md#rbac-cache-with-several-workers).

## 0.5.0

### Every application (0.5.0)

1. Update the runner and the bridge together:

   ```bash
   composer require yii2-extensions/road-runner:^0.5 yii2-extensions/psr-bridge:^0.5
   ```

   If PSR Bridge is only a transitive dependency, update the runner alone and do not add a direct requirement.

2. Use the RoadRunner 3.3.2 binary or later in the 3.x series, and follow the
   [upstream migration guide](https://github.com/roadrunner-server/docs/blob/release/v3/intro/v3-migration.md),
   including reversing the HTTP middleware list from v2025 to preserve its execution order.

3. Remove `resetUploadedFiles` from the application config. PSR Bridge 0.5 resets upload state on every request, and
   while the key is there every request is answered with a `500` for `yii\base\UnknownPropertyException`.

### Only if the application does one of these (0.5.0)

- **Requires `spiral/roadrunner` directly.** Remove the constraint; the runner now requires `roadrunner/roadrunner`.

## 0.4.0

### Every application (0.4.0)

1. Upgrade PHP to 8.3 or later and Yii to `~2.0.55 || ^22.0@dev`.

2. Disable native session cookies before any session opens, and keep Yii cookie validation with a secret key. A missing,
   invalid or tampered session cookie now clears the session ID of the previous request.

3. Remove `request`, `response`, `errorHandler`, `session` and `user` from `persistentComponents`.

### Only if the application runs its own worker loop or entry script (0.4.0)

- Remove finalization or after-send calls made around `RoadRunner::run()`; it now finalizes each request.
- In a custom request loop, call `Application::finalize()` once after each emission attempt, passing `false` on failure,
  and let its errors propagate. Request worker shutdown only before calling `handle()` for a pending dispatch.

## 0.2.0

### Every application (0.2.0)

1. Rename `yii2\extensions\psrbridge\http\StatelessApplication` to `yii2\extensions\psrbridge\http\Application` in
   imports, type hints, PHPDoc and instantiations. No alias is provided.
