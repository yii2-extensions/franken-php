# Running the worker

Start with the [worker entry point](../README.md#quick-start). The examples assume that `web/` is the document root and
`config/web.php` contains the application settings. Run the commands from the project root.

## Standalone binary

Install [FrankenPHP](https://frankenphp.dev/docs/) with the PHP extensions your application needs. On Windows, run the
binary in [WSL](https://learn.microsoft.com/windows/wsl/). During development, watch the Caddyfile for changes.

```bash
frankenphp run --config Caddyfile --watch
```

Restart the workers after changing application code or dependencies. The command above watches the server configuration.
For automatic worker restarts on file changes, see the [worker documentation](https://frankenphp.dev/docs/worker/).

## Local HTTPS and private downloads

This Caddyfile serves `https://localhost:8443`. Put a certificate for `localhost` and its private key in `tls/` outside
the document root. Keep the key out of version control. Your browser must trust the issuer. For local development,
[mkcert](https://github.com/FiloSottile/mkcert) can create a trusted certificate. To use Caddy's local CA instead,
remove `auto_https off` and the `tls` line and trust that CA on the client.

```caddyfile
{
    auto_https off
    admin localhost:2019
    https_port 8443

    frankenphp {
        worker ./web/index.php 2
    }
}

https://localhost:8443 {
    bind 127.0.0.1
    tls ./tls/localhost.pem ./tls/localhost-key.pem

    log

    encode zstd gzip

    root * ./web

    request_header X-Sendfile-Type x-accel-redirect
    request_header X-Accel-Mapping ../private-files=/private-files

    intercept {
        @sendfile header X-Accel-Redirect *
        handle_response @sendfile {
            root * ./private-files
            rewrite * {resp.header.X-Accel-Redirect}
            method * GET
            header -X-Accel-Redirect
            file_server
        }
    }

    php_server {
        try_files {path} index.php
    }
}
```

If your host supports IPv6 loopback, use `bind 127.0.0.1 [::1]` to listen on both loopback addresses.

For Brotli, add `br` to `encode` if the server includes that encoder. The `request_header` directives supply hints to
applications that read them. Yii uses `X-Sendfile` by default. Select the header the interceptor matches in the action
that authorizes the download.

```php
return Yii::$app->response->xSendFile('/report.pdf', 'report.pdf', ['xHeader' => 'X-Accel-Redirect']);
```

Caddy resolves `/report.pdf` under `private-files/` and sends the file. Choose the path on the server after checking
access. Never pass a path supplied by the client directly to `xSendFile()`. If you only need HTTPS, omit both
`request_header` lines and the `intercept` block. See
[FrankenPHP file delivery](https://frankenphp.dev/docs/x-sendfile/) and
[uploads and streaming downloads](examples.md#uploads-and-streaming-downloads).

## Docker

Choose a [FrankenPHP image](https://frankenphp.dev/docs/docker/) that includes your application's PHP extensions. Pin
the version or digest for deployment.

Copy the [HTTPS Caddyfile](#local-https-and-private-downloads) to `Caddyfile.docker`. Remove the entire `bind 127.0.0.1`
line from the copy, including `[::1]` if you added it. This lets the listener accept traffic on the container's network
interface. Both `-p` flags publish port 8443 on the host's loopback interface.

On Linux or WSL, set the project path in your shell.

```bash
project="$PWD"
```

In Git Bash on Windows, use your project's absolute Windows path and disable argument conversion for the Docker command.

```bash
project='K:/projects/my-app'
```

For the [sample configuration](configuration.md#configuration-files), export `COOKIE_VALIDATION_KEY`, `DB_USER` and
`DB_PASSWORD` in the shell that runs Docker. The `--env` flags read their values from that shell. In `config/db.php`,
replace `localhost` with a database host the container can reach.

```bash
MSYS_NO_PATHCONV=1 docker run --rm \
  --name yii2-frankenphp-worker \
  --env COOKIE_VALIDATION_KEY \
  --env DB_USER \
  --env DB_PASSWORD \
  -v "$project:/app" \
  -w /app \
  -p 127.0.0.1:8443:8443 \
  -p 127.0.0.1:8443:8443/udp \
  dunglas/frankenphp frankenphp run --config /app/Caddyfile.docker --adapter caddyfile
```

If you use the image's default Caddyfile, check which
[environment variables](https://frankenphp.dev/docs/config/#environment-variables) it expands. The equivalent worker and
site settings are `FRANKENPHP_CONFIG="worker /app/web/index.php 2"`, `SERVER_NAME="https://localhost:8443"`,
`SERVER_ROOT="/app/web"` and `CADDY_GLOBAL_OPTIONS="auto_https off"`. Images with a `CADDY_SERVER_EXTRA_DIRECTIVES`
placeholder can take `tls /app/tls/localhost.pem /app/tls/localhost-key.pem` there. Use the explicit Caddyfile for the
download interceptor.

## Development only

Set `YII_ENV=dev` and `YII_DEBUG=1` before starting a development worker. For Docker, add
`--env YII_ENV=dev --env YII_DEBUG=1` before the image name. Limit the debugger to trusted local addresses. Keep it out
of production.

On Yii 22, follow the
[debug installation guide](https://github.com/yii2-extensions/debug/blob/main/docs/installation.md) for the package and
mailer constraints. On Yii `2.0.56`, use a compatible release of
[yiisoft/yii2-debug](https://github.com/yiisoft/yii2-debug). Only install one debugger.

The [sample web configuration](configuration.md#configuration-files) already registers the debugger. Add this block
before returning `$config` only if your application does not already bootstrap `debug`.

```php
if (YII_ENV_DEV && YII_DEBUG) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}
```

Docker may forward requests from the host through a bridge gateway. If the toolbar is missing, temporarily log
`Yii::$app->request->userIP` in a development action. Restart the workers and load the page once from the host. Remove
the log statement. Add only the observed address to `allowedIPs` if you trust every client that shares it. Do not allow
the entire bridge subnet. Restart the workers to apply the changes.

Older deployments may use `yii2-extensions/worker-debug:^0.1` and `yii2\extensions\debug\WorkerDebugModule`. Check the
existing lockfile before replacing that module. The [Runtime panel](configuration.md#runtime-panel-of-the-debugger)
belongs to `yii2-extensions/debug`.

[Back to documentation](../README.md#documentation)
