<?php
require_once dirname(__DIR__) . "/vendor/autoload.php";

use Mcp\Capability\Registry\Container;
use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;

set_exception_handler(function (Throwable $t): never {
    mcpLogger()->critical("Uncaught exception: " . $t->getMessage(), [
        "exception" => $t,
    ]);

    exit(1);
});

function mcpLogger(): LoggerInterface
{
    return new class extends AbstractLogger {
        public function log(
            $level,
            Stringable|string $message,
            array $context = [],
        ): void {
            //$debug = $_SERVER["DEBUG"] ?? false;
            $debug = true;
            $_SERVER["FILE_LOG"] = true;
            if (!$debug && "debug" === $level) {
                return;
            }

            $logMessage = sprintf(
                "[%s] %s %s\n",
                strtoupper($level),
                $message,
                [] === $context || !$debug ? "" : json_encode($context),
            );

            if (($_SERVER["FILE_LOG"] ?? false) || !defined("STDERR")) {
                file_put_contents("dev.log", $logMessage, \FILE_APPEND);
            } else {
                fwrite(\STDERR, $logMessage);
            }
        }
    };
}

function container(): Container
{
    $container = new Container();
    $container->set(LoggerInterface::class, mcpLogger());

    return $container;
}
