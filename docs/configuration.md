# Configuration reference

See the [quick start](../README.md#quick-start) for a complete entry point and [deployment](deployment.md) for the
Caddyfile, Docker and development settings.

## Response lifecycle and request isolation

The application applies its container definitions before the runner resolves the emitter, stream factory and
uploaded-file factory. Response conversion also needs a response factory. The bridge creates the server request directly
from PHP globals.

For each native request, the runner creates the PSR request, calls `Application::handle()`, emits the result, and calls
`Application::finalize(success)` once in `finally`. After-send runs only when emission succeeds, including HEAD
responses whose bodies are suppressed. An after-send exception propagates without a second finalization. Keep download
streams open until emission completes. Do not add another finalizer or call Yii `Response::send()`.

Sessions open lazily, when the application first uses them, and the bridge isolates session IDs on every request. Retain
cookie validation and configure its secret. Keep request, response, error handler, session, and user out of
`persistentComponents`. Upload state is reset on every request.

See [worker examples](examples.md) for request limits, memory, sessions, uploads, and streaming, and
[migration checks](migration.md) before changing an existing worker.

## Basic configuration

### Constructor parameters

`FrankenPHP` accepts an `Application` instance.

```php
<?php

declare(strict_types=1);

use yii2\extensions\psrbridge\http\Application;
use yii2\extensions\frankenphp\FrankenPHP;

$app = new Application($config);
$runner = new FrankenPHP($app);
```

#### Memory management

Configure automatic worker restart based on memory usage.

```php
$app = new Application($config);

// override the threshold read from PHP memory_limit
$app->setMemoryLimit(256 * 1024 * 1024); // 256MB

$runner = new FrankenPHP($app);
```

#### Clean state detection

The runner checks `$app->clean()` after each request. It returns `true` if the worker should restart because of memory
usage or a cleanup failure. See [request limits and memory](examples.md#request-limits-and-memory).

### Runtime panel of the debugger

The Runtime panel of [`yii2-extensions/debug`](https://github.com/yii2-extensions/debug) describes the server without
extra application settings. The runner registers the `runtime` component for the debugger to read. Installing the
[debugger](deployment.md#development-only) is optional.

The Runtime card shows the FrankenPHP version and two independent request limits.

| Label            | Example               | Who applies it                            | Set it with                                                                         |
| ---------------- | --------------------- | ----------------------------------------- | ----------------------------------------------------------------------------------- |
| `Worker restart` | `every 1000 requests` | This runner, which ends the worker script | The second constructor argument or the `MAX_REQUESTS` variable. The default is 1000 |
| `Thread restart` | `never`               | FrankenPHP, which restarts the PHP thread | `max_requests` in the Caddyfile, where `0` means `never`                            |

PHP cannot read the Caddyfile, so `Thread restart` shows the `FRANKENPHP_MAX_REQUESTS` environment variable. It is
correct only when the Caddyfile reads that variable, as `max_requests {$FRANKENPHP_MAX_REQUESTS}` does, and it is
missing when the variable is not defined. The number of threads and their state need the admin API, which the runner
does not call.

## Application settings

### Configuration structure

The examples use a Yii basic application with a user model and the Symfony mailer. They assume Gii and a compatible
debugger are installed in development. Supply `COOKIE_VALIDATION_KEY` from your environment and use separate database
credentials for tests.

```text
my-app/
├── config/
│   ├── console.php             # Console application configuration
│   ├── db.php                  # Database configuration
│   ├── params.php              # Application parameters
│   ├── test.php                # Test application configuration
│   ├── test_db.php             # Test database configuration
│   └── web.php                 # Web application configuration
└── Caddyfile                   # Caddy server configuration
```

### Configuration files

console.php

```php
<?php

declare(strict_types=1);

use yii\caching\FileCache;
use yii\log\FileTarget;

/** @var array<string,mixed> $params */
$params = require __DIR__ . '/params.php';
/** @var array<string,mixed> $db */
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'basic-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'app\commands',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
        '@tests' => '@app/tests',
    ],
    'components' => [
        'cache' => [
            'class' => FileCache::class,
        ],
        'log' => [
            'targets' => [
                [
                    'class' => FileTarget::class,
                    'logVars' => [],
                    'levels' => [
                        'error',
                        'warning',
                    ],
                ],
            ],
        ],
        'db' => $db,
    ],
    'params' => $params,
    /*
    'controllerMap' => [
        'fixture' => [ // Fixture generation command line.
            'class' => 'yii\faker\FixtureController',
        ],
    ],
    */
];

if (YII_ENV_DEV && YII_DEBUG) {
    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
    ];
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
```

db.php

```php
<?php

declare(strict_types=1);

return [
    'class' => 'yii\db\Connection',
    'dsn' => 'mysql:host=localhost;dbname=yii2basic',
    'username' => getenv('DB_USER'),
    'password' => getenv('DB_PASSWORD'),
    'charset' => 'utf8mb4',

    // Schema cache options (for production environment)
    //'enableSchemaCache' => true,
    //'schemaCacheDuration' => 60,
    //'schemaCache' => 'cache',
];
```

params.php

```php
<?php

declare(strict_types=1);

return [
    'adminEmail' => 'admin@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',
];
```

test_db.php

```php
<?php

declare(strict_types=1);

/** @var array<string,mixed> $db */
$db = require __DIR__ . '/db.php';

// test database! Important not to run tests on production or development databases
$db['dsn'] = 'mysql:host=localhost;dbname=yii2basic_test';
$db['username'] = getenv('TEST_DB_USER');
$db['password'] = getenv('TEST_DB_PASSWORD');

return $db;
```

test.php

```php
<?php

declare(strict_types=1);

use app\models\User;
use yii\symfonymailer\{Mailer, Message};

/** @var array<string,mixed> $params */
$params = require __DIR__ . '/params.php';
/** @var array<string,mixed> $db */
$db = require __DIR__ . '/test_db.php';

/**
 * Application configuration shared by all test types
 */
return [
    'id' => 'basic-tests',
    'basePath' => dirname(__DIR__),
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'language' => 'en-US',
    'components' => [
        'db' => $db,
        'mailer' => [
            'class' => Mailer::class,
            'viewPath' => '@app/mail',
            // send all mails to a file by default.
            'useFileTransport' => true,
            'messageClass' => Message::class,
        ],
        'urlManager' => [
            'showScriptName' => true,
        ],
        'user' => [
            'identityClass' => User::class,
        ],
        'request' => [
            // note: this key is for testing only. Replace with a secure, random string in production!
            'cookieValidationKey' => 'your-cookie-validation-key',
            'enableCsrfValidation' => false,
            // but if you absolutely need it set cookie domain to localhost
            /*
            'csrfCookie' => [
                'domain' => 'localhost',
            ],
            */
        ],
    ],
    'params' => $params,
];
```

web.php

If your entry point already supplies the [three factory bindings](../README.md#quick-start), omit the `container`
section here.

```php
<?php

declare(strict_types=1);

use app\models\User;
use HttpSoft\Message\{
    ResponseFactory,
    StreamFactory,
    UploadedFileFactory,
};
use Psr\Http\Message\{
    ResponseFactoryInterface,
    StreamFactoryInterface,
    UploadedFileFactoryInterface,
};
use yii\caching\FileCache;
use yii\log\FileTarget;
use yii\gii\Module;
use yii\symfonymailer\Mailer;

/** @var array<string,mixed> $params */
$params = require __DIR__ . '/params.php';
/** @var array<string,mixed> $db */
$db = require __DIR__ . '/db.php';

$config = [
    'id' => 'basic',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => getenv('COOKIE_VALIDATION_KEY') ?: throw new RuntimeException('Missing cookie key.'),
        ],
        'cache' => [
            'class' => FileCache::class,
        ],
        'user' => [
            'identityClass' => User::class,
            'enableAutoLogin' => false,
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => [
            'class' => Mailer::class,
            'viewPath' => '@app/mail',
            // send all mails to a file by default.
            'useFileTransport' => true,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => FileTarget::class,
                    'logVars' => [],
                    'levels' => [
                        'error',
                        'warning',
                    ],
                ],
            ],
        ],
        'db' => $db,
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
        ],
    ],
    'container' => [
        'definitions' => [
            ResponseFactoryInterface::class => ResponseFactory::class,
            StreamFactoryInterface::class => StreamFactory::class,
            UploadedFileFactoryInterface::class => UploadedFileFactory::class,
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV && YII_DEBUG) {
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        'allowedIPs' => ['127.0.0.1', '::1'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => Module::class,
        'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
```

[Back to documentation](../README.md#documentation)
