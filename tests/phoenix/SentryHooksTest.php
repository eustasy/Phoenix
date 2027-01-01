<?php

declare(strict_types=1);

namespace Phoenix\Tests;

class SentryHooksTest extends PhoenixTestCase
{
    public function testHooksRunAgainstTheInstalledSdk(): void
    {
        // Included directly: phoenix_hook_event() would swallow a removed SDK call.
        $script = '<?php chdir('.var_export(dirname(__DIR__, 2), true).');'.<<<'PHP'

            require 'vendor/autoload.php';
            $context = ['settings' => ['sentry_dsn' => 'http://public@127.0.0.1:9/1']];
            include 'src/hooks/phoenix.init.php';
            \Sentry\SentrySdk::getGlobalScope()->addEventProcessor(static function (\Sentry\Event $event) {
                echo $event->getMessage(), '|', $event->getTags()['phoenix.source'];

                return null;
            });
            $context = ['message' => 'boom', 'source' => 'unit'];
            include 'src/hooks/phoenix.error.php';
            PHP;

        $result = $this->runPhpSubprocess($script);
        $this->assertSame('boom|unit', $result['stdout']);
        $this->assertSame(0, $result['exit']);
    }
}
