# Upgrade Guide

## 0.6.0

- Update `yii2-extensions/psr-bridge` to `^0.6` together with this package and follow the
  [PSR Bridge upgrade guide](https://github.com/yii2-extensions/psr-bridge/blob/main/UPGRADE.md#060). The worker needs
  no change: it already attaches a PSR-7 request to every `handle()` call.
- Remove `useSession` from the application config: PSR Bridge 0.6 no longer has it, and the session opens when the
  application first uses it.
- Upgrade Yii to `~2.0.56 || ^22.0@dev`.

## 0.5.0

- If your application requires both `yii2-extensions/road-runner` and `yii2-extensions/psr-bridge` directly at `^0.4`,
  update both constraints to `^0.5` together. If PSR Bridge is only a transitive dependency, do not add a direct
  requirement.
- Use the RoadRunner 3.3.2 binary or later in the 3.x series. Remove any direct `spiral/roadrunner` constraint; the
  adapter now requires `roadrunner/roadrunner`. Follow the
  [upstream migration guide](https://github.com/roadrunner-server/docs/blob/release/v3/intro/v3-migration.md), including
  reversing the HTTP middleware list from v2025 to preserve its execution order.
- Remove `resetUploadedFiles` from the bridge application config. PSR Bridge 0.5 resets upload state automatically.

## 0.4.0

- Upgrade PHP to 8.3 or later and Yii to `~2.0.55 || ^22.0@dev`.
- `RoadRunner::run()` now finalizes each request; remove duplicate finalization or manual after-send calls around it. In
  a custom request loop, call `Application::finalize()` once after each emission attempt, passing `false` on failure,
  and let its errors propagate. Request worker shutdown only before calling `handle()` for a pending dispatch.
- Remove request, response, error handler, session and user instances from `persistentComponents`.
- With lazy sessions, a missing, invalid or tampered cookie clears the previous request's session ID. Disable native
  session cookies before any session opens, and keep Yii cookie validation with a secret key.

## 0.2.0

- Rename `yii2\extensions\psrbridge\http\StatelessApplication` to `yii2\extensions\psrbridge\http\Application` in
  imports, type hints, PHPDoc and instantiations; no alias is provided.
