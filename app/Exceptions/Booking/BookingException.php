<?php

namespace App\Exceptions\Booking;

use App\Exceptions\ApiException;
use App\Http\Resources\BookingResource;
use App\Models\Booking;

/**
 * Single exception class for every domain error in the Booking module.
 *
 * Each named constructor documents one failure case. Add a new one here
 * instead of creating a new exception class — this class is the module's
 * complete error vocabulary.
 */
class BookingException extends ApiException
{
    public static function eventNotFound(): self
    {
        return new self('Event not found', 404);
    }

    public static function seatsUnavailable(): self
    {
        return new self('No available seats', 400);
    }

    public static function alreadyBooked(): self
    {
        return new self('Booking already exists', 400);
    }

    public static function notFound(): self
    {
        return new self('Booking not found', 404);
    }

    public static function invalidQrCode(): self
    {
        return new self('Invalid QR Code', 404);
    }

    public static function alreadyCheckedIn(Booking $booking): self
    {
        return new self('This booking has already been checked in', 400, [
            'checked_in_at' => $booking->checked_in_at,
            'booking' => new BookingResource($booking),
        ]);
    }
    public static function forbidden(): self
{
    return new self(
        message: 'You are not authorized to access this booking.',
        statusCode: 403
    );
}
}
