<?php

namespace App\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

final class RedactSensitiveDataProcessor implements ProcessorInterface
{
    private readonly SensitiveDataRedactor $redactor;

    public function __construct(?SensitiveDataRedactor $redactor = null)
    {
        $this->redactor = $redactor ?? new SensitiveDataRedactor;
    }

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->redactor->redactString($record->message),
            context: $this->redactor->redactArray($record->context),
            extra: $this->redactor->redactArray($record->extra),
        );
    }
}
