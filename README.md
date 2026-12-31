<!-- markdownlint-disable MD041 -->
<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_dark.svg">
        <source media="(prefers-color-scheme: light)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg">
        <img src="https://www.yiiframework.com/image/design/logo/yii3_full_for_dark.svg" alt="Yii Framework" width="80%">
    </picture>
    <h1 align="center">FrankenPHP</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/yii2-extensions/franken-php/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-extensions/franken-php/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://codecov.io/github/yii2-extensions/franken-php" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/yii2-extensions/franken-php.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://dashboard.stryker-mutator.io/reports/github.com/yii2-extensions/franken-php/main" target="_blank">
        <img src="https://img.shields.io/endpoint?style=for-the-badge&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fyii2-extensions%2Ffranken-php%2Fmain" alt="Mutation Testing">
    </a>
    <a href="https://github.com/yii2-extensions/franken-php/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-extensions/franken-php/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>Run your Yii2 applications in FrankenPHP worker mode</strong><br>
    <em>Each worker boots Yii once, on top of the PSR-7 bridge, with HTTP/2 and HTTP/3 from the server</em>
</p>

## Installation

Use PHP `8.4` or later with `filter` and `mbstring`, Yii `~2.0.56` or `^22.0@dev`, and a
[FrankenPHP server](https://frankenphp.dev/docs/). In your application, run

```bash
composer require yii2-extensions/franken-php:^0.7 httpsoft/http-message
```

### Quick start

Use this worker entry point in `web/index.php`. Keep your routes and a secret `request.cookieValidationKey` in
`config/web.php`.

```php
<?php

declare(strict_types=1);

use HttpSoft\Message\{ResponseFactory, StreamFactory, UploadedFileFactory};
use Psr\Http\Message\{
    ResponseFactoryInterface,
    StreamFactoryInterface,
    UploadedFileFactoryInterface,
};
use yii2\extensions\frankenphp\FrankenPHP;
use yii2\extensions\psrbridge\http\Application;

ini_set('session.use_cookies', '0');

define('YII_DEBUG', filter_var(getenv('YII_DEBUG'), FILTER_VALIDATE_BOOLEAN));
define('YII_ENV', getenv('YII_ENV') ?: 'prod');

require dirname(__DIR__) . '/vendor/autoload.php';
if (!class_exists(Yii::class)) {
    require dirname(__DIR__) . '/vendor/yiisoft/yii2/Yii.php';
}

$config = require dirname(__DIR__) . '/config/web.php';

$config['container']['definitions'][ResponseFactoryInterface::class] = ResponseFactory::class;
$config['container']['definitions'][StreamFactoryInterface::class] = StreamFactory::class;
$config['container']['definitions'][UploadedFileFactoryInterface::class] = UploadedFileFactory::class;

(new FrankenPHP(new Application($config)))->run();
```

Save this `Caddyfile` in the project root.

```caddyfile
{
    frankenphp {
        worker ./web/index.php 2
    }
}

http://127.0.0.1:8080 {
    bind 127.0.0.1
    root * ./web
    php_server
}
```

Run `frankenphp run --config Caddyfile` from that directory and open <http://127.0.0.1:8080/>.

## Benchmark

A local client sent 48 requests/s to `GET /orders?page=2`, rotating through 96 authenticated sessions. The client, PHP
`8.5.14`, PostgreSQL and Valkey shared one Ryzen 5 5600X. Workers used version `0.7.0` of the adapter and PSR Bridge.

| Yii          | Mode    | p50 (ms) | p95 (ms) | p99 (ms) | CPU (ms/response) | PSS (MiB) |
| ------------ | ------- | -------: | -------: | -------: | ----------------: | --------: |
| `2.0.56`     | Classic |     9.08 |     9.46 |    10.13 |              5.21 |     121.5 |
| `2.0.56`     | Worker  |     2.33 |     2.59 |     3.47 |              1.40 |     127.0 |
| `22.0.x-dev` | Classic |     9.03 |     9.43 |    10.09 |              5.16 |     121.1 |
| `22.0.x-dev` | Worker  |     2.33 |     2.59 |     3.49 |              1.40 |     127.4 |

Each row shows the median across four 30-second runs. CPU time and memory include Caddy and PHP. All 23,040 responses
passed validation and arrived before the cutoff. See the [methodology and results](docs/benchmark.md) for the SQL, all
three request rates and the worker comparison with `0.6.2`.

## Documentation

- [Installation](docs/installation.md) and [deployment with TLS, Docker and file downloads](docs/deployment.md)
- [Configuration](docs/configuration.md) and [worker examples](docs/examples.md)
- [Upgrading](UPGRADE.md), [migration checks](docs/migration.md) and [testing](docs/testing.md)
- [Benchmark](docs/benchmark.md): methodology and results of the orders page comparison
- [Yii 22 guides](https://yii2-framework.github.io/docs/extensions/franken-php/) and
  [API reference](https://yii2-framework.github.io/docs/extensions/franken-php/reference/)

## AI assistance

See the [worker skill](docs/agents.md), its [source](skills/yii2-frankenphp-worker/SKILL.md) and the
[Yii 22 skill](https://yii2-framework.github.io/docs/guide/skills/yii2-framework/). The
[agent guide](https://yii2-framework.github.io/docs/project/ai-agents/) explains how to use the
[documentation index](https://yii2-framework.github.io/docs/llms.txt) and Markdown pages (`index.md`). Check the
[repository guides](#documentation), source and [changelog](CHANGELOG.md) for your installed version.

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.4-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.4/en.php)
[![Yii 2.0.56+](https://img.shields.io/badge/%3E%3D2.0.56-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/releases/tag/2.0.56)
[![Yii 22.0.x](https://img.shields.io/badge/22.0.x-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/tree/22.0)
[![Latest Stable Version](https://img.shields.io/packagist/v/yii2-extensions/franken-php.svg?style=for-the-badge&logo=packagist&logoColor=white&label=Stable)](https://packagist.org/packages/yii2-extensions/franken-php)
[![Total Downloads](https://img.shields.io/packagist/dt/yii2-extensions/franken-php.svg?style=for-the-badge&logo=composer&logoColor=white&label=Downloads)](https://packagist.org/packages/yii2-extensions/franken-php)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/yii2-extensions/franken-php/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/yii2-extensions/franken-php/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/yii2-extensions/franken-php/actions/workflows/quality.yml)
[![StyleCI](https://img.shields.io/badge/dynamic/xml?url=https%3A%2F%2Fgithub.styleci.io%2Frepos%2F1031393416%2Fshield%3Fbranch%3Dmain&query=%2F%2F*%5Blocal-name%28%29%3D%27text%27%5D%5B2%5D&label=StyleCI&style=for-the-badge&logo=github&logoColor=white&color=4F5D95)](https://github.styleci.io/repos/1031393416?branch=main)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/yii2-extensions/franken-php/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/yii2-extensions/franken-php)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/yii2-extensions/franken-php/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/yii2-extensions/franken-php/actions/workflows/security.yml)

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
