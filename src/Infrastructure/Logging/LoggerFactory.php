<?php

declare(strict_types=1);

namespace Lucasbmmn\Framework\Infrastructure\Logging;

use Lucasbmmn\Framework\Application\ApplicationPathsInterface;
use Lucasbmmn\Framework\Infrastructure\Logging\Context\RequestIdProviderInterface;
use Lucasbmmn\Framework\Infrastructure\Logging\Handler\DynamicFingersCrossedHandler;
use Lucasbmmn\Framework\Infrastructure\Logging\Processor\RequestIdProcessor;
use Lucasbmmn\Framework\Infrastructure\Logging\Processor\SensitiveDataProcessor;
use Lucasbmmn\Framework\Infrastructure\Logging\Property\FingersCrossedProperties;
use Lucasbmmn\Framework\Infrastructure\Logging\Property\LoggerProperties;
use Lucasbmmn\Framework\Infrastructure\Logging\Sanitizer\SensitiveDataRedactorInterface;
use Monolog\Formatter\JsonFormatter;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Override;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Factory creating configured Monolog loggers with processors, formatters, and optional error dumping.
 */
final readonly class LoggerFactory implements LoggerFactoryInterface
{
    /**
     * @param LoggerProperties               $properties               Primary logger settings.
     * @param FingersCrossedProperties       $fingersCrossedProperties Fingers-crossed error dump settings.
     * @param RequestIdProviderInterface     $requestIdProvider        Provider for correlation request IDs.
     * @param SensitiveDataRedactorInterface $redactor                 Redactor for sanitizing sensitive fields.
     * @param ApplicationPathsInterface      $paths                    Application paths provider.
     */
    public function __construct(
        private LoggerProperties $properties,
        private FingersCrossedProperties $fingersCrossedProperties,
        private RequestIdProviderInterface $requestIdProvider,
        private SensitiveDataRedactorInterface $redactor,
        private ApplicationPathsInterface $paths,
    ) {}

    #[Override]
    public function createLogger(): LoggerInterface
    {
        if (!$this->properties->isEnabled()) {
            return new NullLogger();
        }

        $logPath = $this->paths->resolve($this->properties->getPath());
        $logDir = dirname($logPath);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0o755, true);
        }

        $logger = new Logger($this->properties->getName());
        $logger->pushProcessor(new RequestIdProcessor($this->requestIdProvider));
        $logger->pushProcessor(new SensitiveDataProcessor($this->redactor));

        $formatter = $this->properties->getFormat()->isJson()
            ? new JsonFormatter()
            : new LineFormatter(null, null, true, true, true);

        // Main app.log handler (rotating daily if maxFiles > 0, otherwise standard stream handler)
        $mainStreamHandler = $this->properties->getMaxFiles() > 0
            ? new RotatingFileHandler($logPath, $this->properties->getMaxFiles(), $this->properties->getLevel())
            : new StreamHandler($logPath, $this->properties->getLevel());
        $mainStreamHandler->setFormatter($formatter);
        $logger->pushHandler($mainStreamHandler);

        // Optional separate FingersCrossed handler for error trace dumps (saved in Y-m-d-H-i-s_ID.log)
        if ($this->fingersCrossedProperties->isEnabled()) {
            $fcLogDir = $this->paths->resolve($this->fingersCrossedProperties->getDir());
            if (!is_dir($fcLogDir)) {
                mkdir($fcLogDir, 0o755, true);
            }

            $fingersCrossedHandler = new DynamicFingersCrossedHandler(
                logDir: $fcLogDir,
                requestIdProvider: $this->requestIdProvider,
                actionLevel: $this->fingersCrossedProperties->getActionLevel(),
                level: $this->properties->getLevel(),
                formatter: $formatter,
            );
            $logger->pushHandler($fingersCrossedHandler);
        }

        return $logger;
    }
}
