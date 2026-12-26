<?php

declare(strict_types=1);

namespace yii2\extensions\frankenphp;

use yii\web\IdentityInterface;
use yii2\extensions\psrbridge\http\Application;
use yii2\extensions\psrbridge\runtime\AbstractRuntime;

use function getenv;
use function ltrim;

/**
 * Describes the FrankenPHP worker to a debugger, with what FrankenPHP tells PHP; it never calls the admin API.
 *
 * {@see FrankenPHP::run()} registers it; applications do not construct it.
 */
final class Runtime extends AbstractRuntime
{
    /**
     * Creates a new instance of the {@see Runtime} class.
     *
     * @param Application $app Application instance.
     * @param int $maxRequests Number of requests after which the runner ends the worker script.
     *
     * @phpstan-param Application<IdentityInterface> $app
     */
    public function __construct(Application $app, private readonly int $maxRequests)
    {
        parent::__construct($app);
    }

    /**
     * Returns the two independent request limits.
     *
     * The runner ends the worker script after the first, and FrankenPHP restarts the PHP thread after the second. PHP
     * cannot read the `max_requests` option of the Caddyfile, so the second one is the `FRANKENPHP_MAX_REQUESTS`
     * variable and is missing when the environment does not define it.
     *
     * @return array{sections: array{'Request limits': array<string, int|string>}} Limits by label.
     */
    public function getDetails(): array
    {
        $limits = ['Worker script ends after (runner limit)' => $this->maxRequests];

        $threadLimit = getenv('FRANKENPHP_MAX_REQUESTS');

        if ($threadLimit !== false) {
            $limits['PHP thread restarts after (FRANKENPHP_MAX_REQUESTS)'] = $threadLimit === '0'
                ? 'never'
                : $threadLimit;
        }

        return ['sections' => ['Request limits' => $limits]];
    }

    /**
     * Returns the display name of the server.
     */
    public function getName(): string
    {
        return 'FrankenPHP';
    }

    /**
     * Returns the version of FrankenPHP, without the `v` prefix, or `null` when PHP does not report it.
     */
    public function getVersion(): string|null
    {
        $version = phpversion('frankenphp');

        return $version === false
            ? null
            : ltrim($version, 'v');
    }
}
