<?php

declare(strict_types=1);

/**
 * Derafu: ESC/POS - Receipt printer library (Mike42 backend).
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsEscpos;

use Derafu\Escpos\Adapter\Mike42Printer;
use Derafu\Escpos\EscposPrinter;
use Mike42\Escpos\PrintConnectors\MemoryPrintConnector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The `connector` option is either the configuration of a connector (an array
 * with its `type`) or an already-built connector instance.
 */
#[CoversClass(EscposPrinter::class)]
#[UsesClass(Mike42Printer::class)]
final class EscposPrinterConnectorOptionTest extends TestCase
{
    #[Test]
    public function acceptsAnAlreadyBuiltConnectorInstance(): void
    {
        $connector = new MemoryPrintConnector();

        $printer = new EscposPrinter(['connector' => $connector]);
        $printer->println('Hello');
        $printer->end();

        // What the printer sent went through the instance that was passed.
        $this->assertStringContainsString('Hello', $connector->getData());
    }

    #[Test]
    public function acceptsTheConfigurationOfAConnector(): void
    {
        $printer = new EscposPrinter(['connector' => ['type' => 'memory']]);
        $printer->println('Hello');

        $this->assertStringContainsString('Hello', $printer->end());
    }

    #[Test]
    public function usesTheMemoryConnectorByDefault(): void
    {
        $printer = new EscposPrinter();
        $printer->println('Hello');

        $this->assertStringContainsString('Hello', $printer->end());
    }

    #[Test]
    public function usesThePrinterThatIsGiven(): void
    {
        $connector = new MemoryPrintConnector();
        $printer = new EscposPrinter([], new Mike42Printer($connector));
        $printer->print('Hello');

        $this->assertSame("\x1b@Hello", $connector->getData());
        unset($printer);
    }

    #[Test]
    public function closesItsConnectorWhenItIsDestroyed(): void
    {
        // A connector that is not closed complains when it is destroyed.
        $notices = [];
        set_error_handler(static function (int $level, string $message) use (&$notices): bool {
            $notices[] = $message;

            return true;
        }, E_USER_NOTICE);

        try {
            $connector = new MemoryPrintConnector();
            $printer = new EscposPrinter(['connector' => $connector]);
            unset($printer, $connector);
            // The objects of the printer reference each other: they are
            // destroyed when the cycles are collected.
            gc_collect_cycles();
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $notices);
    }
}
