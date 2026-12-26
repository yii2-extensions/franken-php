<?php

declare(strict_types=1);

namespace yii2\extensions\frankenphp\tests;

use PHPUnit\Framework\Attributes\{DataProviderExternal, Group, TestWith};
use yii2\extensions\frankenphp\{FrankenPHP, Runtime};
use yii2\extensions\frankenphp\tests\provider\RuntimeProvider;
use yii2\extensions\frankenphp\tests\support\stub\HTTPFunctions;
use yii2\extensions\frankenphp\tests\support\TestCase;

use function getenv;
use function putenv;

use const PHP_INT_MAX;

/**
 * Unit tests for the {@see Runtime} description that the runner registers in the application.
 *
 * {@see RuntimeProvider} for test case data providers.
 */
#[Group('frankenphp')]
final class RuntimeTest extends TestCase
{
    /**
     * Value of `FRANKENPHP_MAX_REQUESTS` before each test.
     */
    private string|false $threadLimit = false;

    /**
     * @param array<string, int|string> $expected
     */
    #[DataProviderExternal(RuntimeProvider::class, 'requestLimits')]
    public function testReportsRequestLimitsThatPhpCanRead(int $maxRequests, string|null $variable, array $expected): void
    {
        if ($variable !== null) {
            putenv("FRANKENPHP_MAX_REQUESTS={$variable}");
        }

        self::assertSame(
            ['sections' => ['Request limits' => $expected]],
            $this->runWorker($maxRequests)->getDetails(),
            'Each known limit must name its owner.',
        );
    }

    #[TestWith(['v1.14.2', '1.14.2'], 'prefixed version')]
    #[TestWith([false, null], 'unknown version')]
    public function testReportsServerOfTheWorker(string|false $version, string|null $expected): void
    {
        HTTPFunctions::setExtensionVersion($version);

        $runtime = $this->runWorker(1);

        self::assertSame(
            'FrankenPHP',
            $runtime->getName(),
            'Server must be named.',
        );
        self::assertSame(
            $expected,
            $runtime->getVersion(),
            'Version must have no prefix.',
        );
        self::assertTrue(
            $runtime->isWorker(),
            'The runner only runs in a worker.',
        );
        self::assertSame(
            1,
            $runtime->getWorkerStats()['requests'] ?? null,
            'Handled request must be counted.',
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->threadLimit = getenv('FRANKENPHP_MAX_REQUESTS');

        putenv('FRANKENPHP_MAX_REQUESTS');
    }

    protected function tearDown(): void
    {
        putenv('FRANKENPHP_MAX_REQUESTS' . ($this->threadLimit === false ? '' : "={$this->threadLimit}"));

        parent::tearDown();
    }

    /**
     * Serves one request and returns the runtime found in the application.
     */
    private function runWorker(int $maxRequests): Runtime
    {
        HTTPFunctions::setKeepRunning(false);

        $app = $this->application();

        $app->setMemoryLimit(PHP_INT_MAX);

        (new FrankenPHP($app, $maxRequests))->run();

        $runtime = $app->get('runtime');

        self::assertInstanceOf(
            Runtime::class,
            $runtime,
            'Runner must register the runtime.',
        );

        return $runtime;
    }
}
