<?php

namespace App\Exceptions\Report;

use App\Exceptions\ApiException;

/**
 * Single exception class for every domain error in the Report module.
 *
 * Each named constructor documents one failure case. Add a new one here
 * instead of creating a new exception class — this class is the module's
 * complete error vocabulary.
 */
class ReportException extends ApiException
{
    public static function pdfGenerationFailed(): self
    {
        return new self('Unable to generate PDF report. Please try again.', 500);
    }
}
