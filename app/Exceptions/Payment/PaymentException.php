<?php

namespace App\Exceptions\Payment;

use App\Exceptions\ApiException;

/**
 * Single exception class for every domain error in the Payment module.
 *
 * Each named constructor documents one failure case. Add a new one here
 * instead of creating a new exception class — this class is the module's
 * complete error vocabulary.
 */
class PaymentException extends ApiException
{
    public static function bookingNotFound(): self
    {
        return new self('Booking not found', 404);
    }

    public static function eventNotFound(): self
    {
        return new self('The event for this booking no longer exists', 404);
    }

    public static function alreadyPaid(): self
    {
        return new self('This booking has already been paid', 400);
    }

    public static function checkoutFailed(): self
    {
        return new self('Unable to start payment. Please try again in a moment.', 502);
    }

    public static function notFound(): self
    {
        return new self('Payment not found', 404);
    }
}
