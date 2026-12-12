<?php

use PHPUnit\Framework\TestCase;

require __DIR__ . '/src/CommandTesterTrait.php';
require __DIR__ . '/src/TestRoboFile.php';

class PapCommandsTest extends TestCase
{
    use CommandTesterTrait;

    /** @var string[] */
    protected $commandClass;

    /**
     * Prepare CLI setup
     */
    protected function setUp(): void
    {
        $this->commandClass = [ TestRoboFile::class ];
        $this->setupCommandTester('TestFixtureApp', '1.0.1');
    }

    /**
     * Data provider for testExampleCommands.
     *
     * Structure: Expected output snippets, expected status codes
     * and CLI arguments for various commands.
     */
    public static function generalCommandsProvider()
    {
        return [
            // Init command (pap.yml exists in fixtures, --no-interaction aborts)
            [
                'Aborted',
                0,
                'init', '--no-interaction',
            ],

            // Basic commands
            [
                'publish',
                0,
                'list',
            ],
            [
                'help',
                0,
                'help',
            ],
            [
                'repository-path:',
                0,
                'show',
            ],
            [
                'sync-paths',
                0,
                'show',
            ],
            [
                'Stage',
                0,
                'show', 'stages',
            ],
            [
                '"repository-path":',
                0,
                'show', 'json',
            ],
            [
                '"default-stage": "local"',
                0,
                'show', 'json',
            ],
            [
                'Configuration is valid',
                0,
                'validate',
            ],

            // Lint commands
            [
                'my lint check script',
                0,
                'lint',
            ],
            [
                'my lint check script',
                0,
                'lint:check',
            ],
            [
                'my lint fix script',
                0,
                'lint:fix',
            ],

            // Build commands
            [
                'buildassets script',
                0,
                'buildassets',
            ],
            [
                'Installing packages',
                0,
                'buildapp',
            ],
            [
                'buildassets script',
                0,
                'build',
            ],

            // Test commands
            [
                'unit test script',
                0,
                'test:unit',
            ],
            [
                'unit test script',
                0,
                'unittest', // Backwards compatible alias
            ],
            [
                'integration test script',
                0,
                'test:integration',
            ],
            [
                'integration test script',
                0,
                'integrationtest', // Backwards compatible alias
            ],
            [
                'integration test script',
                0,
                'test', // Backwards compatible alias for test:integration
            ],
            [
                'Stage origin not configured',
                1,
                'test:smoke', '-s', 'not-existing-stage'
            ],
            [
                'Stage origin not configured',
                1,
                'test:smoke', '-s', 'faulty'
            ],
            [
                'Smoke test successful',
                0,
                'test:smoke', '-s', 'live'
            ],
            [
                'Smoke test successful',
                0,
                'smoketest', '-s', 'live' // Backwards compatible alias
            ],
            [
                'Stage origin not configured',
                1,
                'smoketest', '-s', 'faulty' // Alias passes on the exit code
            ],

            // Simulation mode (user defined scripts are not executed)
            [
                'Simulation - Skipping script: echo "my lint check script"',
                0,
                'lint', '--simulate'
            ],
            [
                'Simulation - Skipping remote command on live: ls',
                0,
                'ssh:exec', '-s', 'live', '-c', 'ls', '--simulate'
            ],

            // Deploy commands (test error messages without actual SSH)
            [
                'Stage not configured',
                1,
                'sync', '-s', 'not-existing-stage'
            ],
            [
                'Stage not configured',
                0,
                'deploy', '-s', 'not-existing-stage'
            ],
            [
                'Skipping synchronisation - No host configured',
                0,
                'deploy', '-s', 'local'
            ],

            // SSH commands (test error messages)
            [
                'Stage not configured',
                1,
                'ssh:connect', '-s', 'not-existing-stage'
            ],
            [
                'No command specified',
                1,
                'ssh:exec', '-s', 'live'
            ],

            // Composer commands (test error messages)
            [
                'Stage not configured',
                1,
                'composer:command', '-s', 'not-existing-stage'
            ],
            [
                'Stage not configured',
                0,
                'composer:install', '-s', 'not-existing-stage'
            ],

            // Publish workflow (runs through lint, unit tests, deploy with sync skipped, smoke and integration tests)
            [
                'unit test script',
                0,
                'publish',
            ],
        ];
    }

    /**
     * @dataProvider generalCommandsProvider
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testGeneralCommands($expectedOutput, $expectedStatus, $CliArguments)
    {
        // Change working directory to load fixture files
        chdir(__DIR__ . '/../fixtures/');

        // Create Robo arguments and execute a runner instance (verbose to capture task output)
        $argv = $this->argv(func_get_args());
        $argv[] = '-v';
        list($actualOutput, $statusCode) = $this->execute($argv, $this->commandClass);

        // Confirm that our output and status code match expectations
        $this->assertStringContainsString($expectedOutput, $actualOutput);
        $this->assertEquals($expectedStatus, $statusCode);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testValidateReportsSchemaErrors()
    {
        // Change working directory to load the invalid fixture file
        chdir(__DIR__ . '/../fixtures/invalid-schema/');

        list($actualOutput, $statusCode) = $this->execute(['pap', 'validate'], $this->commandClass);

        $this->assertEquals(1, $statusCode);
        $this->assertStringContainsString('Configuration is invalid', $actualOutput);
        $this->assertStringContainsString('The property sync-path is not defined', $actualOutput);
        $this->assertStringContainsString('stages.live.port', $actualOutput);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testValidateReportsMissingValues()
    {
        // Change working directory to load the invalid fixture file
        chdir(__DIR__ . '/../fixtures/invalid-values/');

        list($actualOutput, $statusCode) = $this->execute(['pap', 'validate'], $this->commandClass);

        $this->assertEquals(1, $statusCode);
        $this->assertStringContainsString('Configuration is invalid', $actualOutput);
        $this->assertStringContainsString('Stage »missing« is not configured', $actualOutput);
        $this->assertStringContainsString('stages.live - Missing »user«', $actualOutput);
        $this->assertStringContainsString('settings.sync-paths[0] - Both »source« and »target« are required', $actualOutput);
    }
}
