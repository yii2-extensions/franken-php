# Upgrade Guide

Each release lists first what every application has to do, then the cases that apply only to some applications. When
upgrading across several releases, apply them in order, oldest first. Every release of this package goes with the PSR
Bridge release of the same number; read its
[upgrade guide](https://github.com/yii2-extensions/psr-bridge/blob/main/UPGRADE.md) too.

## 0.7.0

### Every application (0.7.0)

1. Upgrade PHP to `8.4` or later for Composer, CLI commands and workers before updating the runner.
2. Apply the [PSR Bridge `0.7.0` guide](https://github.com/yii2-extensions/psr-bridge/blob/main/UPGRADE.md#070).

## 0.6.0

### Every application (0.6.0)

1. Update the runner and the bridge together, and Yii to `2.0.56` or later:

   ```bash
   composer require yii2-extensions/franken-php:^0.6 yii2-extensions/psr-bridge:^0.6 yiisoft/yii2:~2.0.56
   ```

   An application on Yii 22 replaces `yiisoft/yii2:~2.0.56` with `yiisoft/yii2:^22.0@dev`.

   The runner `0.5` does not start with the bridge `0.6`, and the runner `0.6` does not start with the bridge `0.5`.

2. Remove `useSession` from the application config. PSR Bridge `0.6` no longer has it, and while the key is there every
   request is answered with a `500` for `yii\base\UnknownPropertyException`. The session opens when the application
   first uses it.

3. Apply the [PSR Bridge `0.6.0` guide](https://github.com/yii2-extensions/psr-bridge/blob/main/UPGRADE.md#060). The
   worker entry script needs no change.

### Only if the application does one of these (0.6.0)

- **Registers a `ServerRequestFactoryInterface` or `yii2\extensions\psrbridge\creator\ServerRequestCreator` in the
  container for the runner.** Remove both definitions; the runner creates the request with
  `yii2\extensions\psrbridge\creator\ServerRequest::fromGlobals()`. Keep the definitions of `ResponseFactoryInterface`,
  `StreamFactoryInterface` and `UploadedFileFactoryInterface`.
- **Uses `yii\rbac\DbManager` with a cache and several workers.** It can serve stale roles and permissions; set the
  class of `authManager` to `yii2\extensions\psrbridge\rbac\DbManager`.

## 0.5.0

### Every application (0.5.0)

1. Update the runner and the bridge together:

   ```bash
   composer require yii2-extensions/franken-php:^0.5 yii2-extensions/psr-bridge:^0.5.1
   ```

2. Remove `resetUploadedFiles` from the application config. While the key is there every request is answered with a
   `500` for `yii\base\UnknownPropertyException`.

## 0.4.0

### Every application (0.4.0)

1. Upgrade PHP to `8.3` or later and Yii to `~2.0.55 || ^22.0@dev`.

2. Update the runner and the bridge together; the runner requires `Application::finalize()`:

   ```bash
   composer require yii2-extensions/franken-php:^0.4 yii2-extensions/psr-bridge:^0.4
   ```

3. Read the [migration guide](https://github.com/yii2-extensions/franken-php/blob/0.4.1/docs/migration.md) for session
   isolation, uploads and the worker lifecycle.

### Only if the application does one of these (0.4.0)

- **Adds its own finalization around the runner, or calls Yii `Response::send()` in the worker.** Remove both; the
  runner finalizes once after emission. Keep response streams open until emission finishes.
- **Expects a body in the response to a HEAD request.** HEAD requests no longer return one; update the tests that
  expected it.

## 0.2.0

### Every application (0.2.0)

1. Rename `yii2\extensions\psrbridge\http\StatelessApplication` to `yii2\extensions\psrbridge\http\Application` in
   imports, type hints, PHPDoc and instantiations. No alias is provided.
