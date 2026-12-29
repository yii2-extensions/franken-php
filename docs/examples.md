# Worker examples

## Entry script

Use the [quick start](../README.md#quick-start) to create `web/index.php` in an existing Yii application. It binds the
response, stream and uploaded-file factories. Set the request's secret `cookieValidationKey` in `config/web.php` and
keep the application's routes and identity configuration.

The runner calls `Application::handle()`, emits the response and calls `finalize()` once in `finally`. For HEAD, it
emits only the status and headers. After-send handlers run only after successful emission. Leave `finalize()`,
`Application::run()` and `Response::send()` out of your handlers.

## Request limits and memory

The constructor limit takes priority over `$_ENV['MAX_REQUESTS']`. When that entry is absent, the runner reads the
process environment with `getenv('MAX_REQUESTS')`. The default is 1,000 requests if the value is missing or nonnumeric.
This example sets the limit to 500.

```php
$app = new \yii2\extensions\psrbridge\http\Application($config);
$app->setMemoryLimit(256 * 1024 * 1024);

$runner = new \yii2\extensions\frankenphp\FrankenPHP($app, maxRequests: 500);
$runner->run();
```

After each request the runner calls `clean()`. The bridge asks for a new worker if allocated memory reaches 90% of the
limit after collection or if cleanup failed. It checks for cycles every ten requests by default and sooner if memory
grows by 8 MiB or reaches the threshold. Without `setMemoryLimit()`, the bridge reads PHP's `memory_limit`. An unlimited
setting maps to `PHP_INT_MAX`.

The runner returns `ServerExitCode::OK->value` when `clean()` asks for a restart and
`ServerExitCode::REQUEST_LIMIT->value` at the request limit or a native stop signal. A nonpositive request limit still
allows one request. Let the script return naturally. Passing the runner's return value to `exit()` would signal a
failure on a routine request limit.

## Sessions and persistent components

The default persistent components are `db` and `cache`. To choose the components explicitly, set the list before
starting the runner.

```php
$app = new \yii2\extensions\psrbridge\http\Application($config);
$app->persistentComponents = ['db', 'cache'];

(new \yii2\extensions\frankenphp\FrankenPHP($app))->run();
```

Lazy sessions remain isolated per visitor. Keep session, user, request, response, and error handler out of persistent
components. Keep cookie validation enabled for browser sessions. Use the bridge's
[configuration guide](https://github.com/yii2-extensions/psr-bridge/blob/main/docs/configuration.md) for strict session
IDs, JSON parsing from globals, and cookie settings.

## Uploads and streaming downloads

Retrieve uploads through `yii2\extensions\psrbridge\http\UploadedFile`, validate their content and size with the
application's upload model, and save them under server-generated names outside the public directory. Do not use client
filenames as storage paths. Check `saveAs()` before reporting success.

Keep file response streams open through emission. The bridge emitter reads bounded chunks. Check the returned bytes and
`Content-Range` when using partial responses; after-send handlers may release resources after successful emission. See
the bridge's [upload and download examples](https://github.com/yii2-extensions/psr-bridge/blob/main/docs/examples.md).

[Back to documentation](../README.md#documentation)
