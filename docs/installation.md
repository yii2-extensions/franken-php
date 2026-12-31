# Installation guide

Use [FrankenPHP](https://frankenphp.dev/docs/) with PHP `8.4` or later, `filter` and `mbstring`. The adapter supports
Yii `~2.0.56 || ^22.0@dev`. Check the PHP requirements of the application and its other dependencies as well.

## Install the packages

In an existing Yii application, install the adapter and a PSR-7/PSR-17 implementation.

```bash
composer require yii2-extensions/franken-php:^0.7 httpsoft/http-message
composer check-platform-reqs
```

Composer installs the adapter and PSR Bridge `^0.7`. Install the server separately and check the extensions in the
worker's PHP build. Keep the resolved versions in `composer.lock`. The adapter ships no frontend assets.

If your application requires `^0.6.2`, follow the [upgrade steps](../UPGRADE.md#070) for both packages. Keep the `@dev`
stability flag scoped to Yii 22.

## Configure the worker

The [quick start](../README.md#quick-start) includes the worker entry point, a local Caddyfile and the command to start
the server. Keep your routes, identity class and a secret `request.cookieValidationKey` in the application
configuration. Keep cookie and CSRF validation enabled for browser requests. The bridge handles session cookies, so
disable native PHP session cookies before opening a session.

The example binds three HttpSoft factories. To substitute another implementation, bind its response, stream and
uploaded-file factories. The bridge builds its own server request from PHP globals.

For HTTPS, Docker, file delivery and development settings, see [running the worker](deployment.md) and the
[FrankenPHP configuration reference](https://frankenphp.dev/docs/config/).

[Back to documentation](../README.md#documentation)
