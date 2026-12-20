<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging\Context {
    use Exception;

    function random_bytes(int $length): string
    {
        if (($GLOBALS['fail_random_bytes_in_logging_test'] ?? false) === true) {
            throw new Exception('Simulated random_bytes failure in RequestIdProvider');
        }

        return random_bytes($length);
    }
}

namespace Tests\Unit\Infrastructure\Logging {
    use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProvider;
    use Override;
    use PHPUnit\Framework\TestCase;

    class RequestIdProviderTest extends TestCase
    {
        #[Override]
        protected function setUp(): void
        {
            $GLOBALS['fail_random_bytes_in_logging_test'] = false;
        }

        #[Override]
        protected function tearDown(): void
        {
            $GLOBALS['fail_random_bytes_in_logging_test'] = false;
        }

        public function testGeneratesHexRequestIdByDefault(): void
        {
            $provider = new RequestIdProvider();
            $id1 = $provider->getRequestId();

            self::assertNotSame('', $id1);
            self::assertSame($id1, $provider->getRequestId()); // cached on same instance
        }

        public function testFallbackJobIdGenerationWhenRandomBytesFails(): void
        {
            $GLOBALS['fail_random_bytes_in_logging_test'] = true;

            $provider = new RequestIdProvider();
            $id = $provider->getRequestId();

            self::assertStringStartsWith('req_', $id);
            self::assertSame(20, strlen($id)); // 'req_' (4 chars) + 16 hex chars
        }

        public function testSetAndResetRequestId(): void
        {
            $provider = new RequestIdProvider();
            $provider->setRequestId('custom-id-99');

            self::assertSame('custom-id-99', $provider->getRequestId());

            $provider->reset();
            self::assertNotSame('custom-id-99', $provider->getRequestId());
        }
    }
}
